/**
 * Extend WP Ajax helper (fetch based).
 *
 * Implementation behind the global `awm_ajax_call()` / `awm_js_ajax_call()` / `awm_serialize_data()`
 * (exposed by awm-global-script.js). The legacy options and callbacks keep working; the call now also
 * returns a Promise, supports a timeout and an AbortSignal, FormData bodies, and never sends the REST
 * nonce to another origin. Audit: docs/ajax-helper-audit.md.
 */

export const DEFAULT_TIMEOUT = 120000;
const NONCE_HEADER = 'x-wp-nonce';
const BODYLESS_METHODS = ['GET', 'HEAD'];

/**
 * Log through the Dynamic Asset Loader logger when it exists (silent in production).
 *
 * @param {string} message Message.
 * @param {*} [context] Extra data.
 * @return {void}
 */
function log(message, context) {
    if (typeof window !== 'undefined' && window.EWPDynamicAssetLoader && typeof window.EWPDynamicAssetLoader.log === 'function') {
        window.EWPDynamicAssetLoader.log(message, context);
    }
}

/**
 * Serialize an object into a bracket-notation query string.
 *
 * @param {Object} obj Data to serialize.
 * @param {string} [prefix] Key prefix for nested values.
 * @return {string} Query string without the leading "?".
 */
export function awm_serialize_data(obj, prefix) {
    const parts = [];
    for (const p in obj) {
        if (!Object.prototype.hasOwnProperty.call(obj, p)) {
            continue;
        }
        const key = prefix ? prefix + '[' + p + ']' : p;
        const value = obj[p];
        if (value !== null && typeof value === 'object') {
            parts.push(awm_serialize_data(value, key));
        } else {
            parts.push(encodeURIComponent(key) + '=' + encodeURIComponent(value === null || value === undefined ? '' : value));
        }
    }
    return parts.join('&');
}

/**
 * Resolve and validate a request URL: only http(s) is accepted (no javascript:, data:, file: …).
 *
 * @param {string} url Absolute or relative URL.
 * @param {string} [base] Base URL (defaults to the current page).
 * @return {URL|null} The resolved URL, or null when invalid.
 */
export function resolveUrl(url, base) {
    if (typeof url !== 'string' || url.trim() === '') {
        return null;
    }
    try {
        const resolved = new URL(url, base || window.location.href);
        return resolved.protocol === 'http:' || resolved.protocol === 'https:' ? resolved : null;
    } catch (e) {
        return null;
    }
}

/**
 * Whether a URL points to the same origin as the page.
 *
 * @param {URL} url Resolved URL.
 * @param {string} [origin] Origin to compare with (defaults to the page origin).
 * @return {boolean} True for same-origin URLs.
 */
export function isSameOrigin(url, origin) {
    return !!url && url.origin === (origin || window.location.origin);
}

/**
 * Append query data to a URL (GET). Arrays are lists of ready "k=v" strings, objects are serialized.
 *
 * @param {string} url Target URL.
 * @param {Object|Array|string} data Data to append.
 * @return {string} URL with the query string.
 */
export function appendQuery(url, data) {
    let params = [];
    if (Array.isArray(data)) {
        params = data;
    } else if (typeof data === 'string' && data !== '') {
        params = [data.replace(/^[?&]/, '')];
    } else if (data && typeof data === 'object' && !(typeof FormData !== 'undefined' && data instanceof FormData)) {
        params = Object.keys(data).map((key) => {
            const value = data[key];
            if (value !== null && typeof value === 'object' && !Array.isArray(value)) {
                return awm_serialize_data(value, key);
            }
            return encodeURIComponent(key) + '=' + encodeURIComponent(value === null || value === undefined ? '' : value);
        });
    }
    params = params.filter((param) => param !== '');
    if (!params.length) {
        return url;
    }
    return url + (url.indexOf('?') === -1 ? '?' : '&') + params.join('&');
}

/**
 * Normalise headers given as `[{header, value}]` or a plain object into a plain object.
 *
 * @param {Array|Object|undefined} headers Headers in either legacy or object form.
 * @return {Object} Header name => value.
 */
export function normalizeHeaders(headers) {
    const out = {};
    if (Array.isArray(headers)) {
        headers.forEach((item) => {
            if (item && item.header) {
                out[item.header] = item.value;
            }
        });
    } else if (headers && typeof headers === 'object') {
        Object.keys(headers).forEach((name) => {
            out[name] = headers[name];
        });
    }
    return out;
}

/**
 * Build the request headers. The REST nonce is only ever sent to the same origin: it is removed from
 * cross-origin requests even when the caller supplied it. A FormData body gets no Content-Type so the
 * browser can set the multipart boundary.
 *
 * @param {Array|Object|undefined} headers Caller headers (undefined = defaults: JSON + nonce).
 * @param {boolean} sameOrigin Whether the target is same-origin.
 * @param {boolean} isFormData Whether the body is FormData.
 * @param {string} nonce REST nonce.
 * @return {Object} Headers for fetch().
 */
export function buildHeaders(headers, sameOrigin, isFormData, nonce) {
    const out = headers === undefined
        ? { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce }
        : normalizeHeaders(headers);
    Object.keys(out).forEach((name) => {
        const lower = name.toLowerCase();
        if (lower === NONCE_HEADER && (!sameOrigin || !out[name])) {
            delete out[name];
        }
        if (lower === 'content-type' && isFormData) {
            delete out[name];
        }
    });
    return out;
}

/**
 * Build the request body. Strings, FormData, Blob and URLSearchParams pass through; anything else
 * is sent as JSON. GET/HEAD never have a body.
 *
 * @param {*} data Request data.
 * @param {string} method Upper-case HTTP method.
 * @return {*} Body for fetch(), or undefined.
 */
export function buildBody(data, method) {
    if (BODYLESS_METHODS.includes(method) || data === undefined || data === null || data === false) {
        return undefined;
    }
    if (typeof data === 'string') {
        return data;
    }
    const passthrough = [typeof FormData !== 'undefined' && FormData, typeof Blob !== 'undefined' && Blob, typeof URLSearchParams !== 'undefined' && URLSearchParams];
    if (passthrough.some((type) => type && data instanceof type)) {
        return data;
    }
    return JSON.stringify(data);
}

/**
 * Parse a response body: JSON when declared (or when it parses), the raw text otherwise.
 *
 * @param {string} text Response text.
 * @param {string} contentType Response Content-Type header.
 * @param {number} status HTTP status.
 * @return {*} Parsed value.
 * @throws {SyntaxError} When the response declares JSON but is not valid JSON.
 */
export function parseResponse(text, contentType, status) {
    if (status === 204 || text === '') {
        return null;
    }
    if (/json/i.test(contentType || '')) {
        return JSON.parse(text);
    }
    try {
        return JSON.parse(text);
    } catch (e) {
        return text;
    }
}

/**
 * Resolve a callback given as a function or as the name of a global function.
 *
 * @param {Function|string|boolean} callback Callback.
 * @return {Function|null} The function, or null.
 */
function resolveCallback(callback) {
    if (!callback) {
        return null;
    }
    const fn = typeof callback === 'function' ? callback : window[callback];
    if (typeof fn !== 'function') {
        console.error('[AWM AJAX] ' + callback + ' function does not exist!');
        return null;
    }
    return fn;
}

/**
 * Run a callback without letting its exceptions break the request lifecycle.
 *
 * @param {Function|string|boolean} callback Callback.
 * @param {Array} args Arguments.
 * @return {void}
 */
function safeCall(callback, args) {
    const fn = resolveCallback(callback);
    if (!fn) {
        return;
    }
    try {
        fn(...args);
    } catch (e) {
        console.error('[AWM AJAX] Error executing callback:', e);
    }
}

/**
 * Dispatch a document CustomEvent.
 *
 * @param {string} name Event name.
 * @param {Object} detail Event detail.
 * @return {void}
 */
function emit(name, detail) {
    try {
        document.dispatchEvent(new CustomEvent(name, { detail }));
    } catch (e) {
        console.error('[AWM AJAX] Error dispatching ' + name + ':', e);
    }
}

/**
 * Merge the caller options with the defaults. The nonce is read at call time.
 *
 * @param {Object} options Caller options.
 * @return {Object} Options.
 */
function mergeOptions(options) {
    const globals = typeof window !== 'undefined' && window.awmGlobals ? window.awmGlobals : {};
    return {
        method: 'POST',
        data: {},
        url: '',
        headers: undefined,
        callback: false,
        errorCallback: false,
        log: false,
        element: false,
        loading: false,
        loadingAutoHide: false,
        timeout: DEFAULT_TIMEOUT,
        signal: null,
        credentials: 'same-origin',
        nonce: globals.nonce || '',
        ...options,
    };
}

/**
 * Run the request and settle with `{ ok, status, data|message, timedOut, aborted }`; never rejects.
 *
 * @param {Object} Options Merged options.
 * @param {URL} target Resolved URL.
 * @param {AbortController} controller Controller used for timeout/abort.
 * @return {Promise<Object>} Outcome.
 */
async function execute(Options, target, controller) {
    const method = String(Options.method).toUpperCase();
    const body = buildBody(Options.data, method);
    const url = BODYLESS_METHODS.includes(method) ? appendQuery(target.href, Options.data) : target.href;
    const headers = buildHeaders(Options.headers, isSameOrigin(target), typeof FormData !== 'undefined' && body instanceof FormData, Options.nonce);
    let timedOut = false;
    const timer = Options.timeout > 0 ? setTimeout(() => {
        timedOut = true;
        controller.abort();
    }, Options.timeout) : null;
    try {
        document.body.classList.remove('awm-ajax-started');
        document.body.classList.add('awm-ajax-processing');
        emit('awm_ajax_processing', { options: Options });
        const response = await fetch(url, { method, headers, body, credentials: Options.credentials, signal: controller.signal });
        const text = await response.text();
        if (!response.ok) {
            return { ok: false, status: response.status, message: text };
        }
        try {
            return { ok: true, status: response.status, data: parseResponse(text, response.headers.get('Content-Type'), response.status) };
        } catch (e) {
            return { ok: false, status: response.status, message: 'JSON parse error: ' + e.message };
        }
    } catch (e) {
        return { ok: false, status: 0, message: timedOut ? 'Request timed out' : (e && e.message) || 'Network error', timedOut, aborted: !timedOut && controller.signal.aborted };
    } finally {
        clearTimeout(timer);
    }
}

/**
 * Apply the outcome: body classes, loading spinner, callbacks and the global events.
 *
 * @param {Object} outcome Result of execute().
 * @param {Object} Options Merged options.
 * @return {Object} Value the call promise resolves with.
 */
function settle(outcome, Options) {
    const body = document.body;
    body.classList.remove('awm-ajax-started', 'awm-ajax-processing');
    if (Options.loading && Options.loadingAutoHide && typeof window.awm_hide_loading === 'function') {
        window.awm_hide_loading(Options.loading);
    }
    if (!outcome.ok) {
        console.error('[AWM AJAX] Request failed with status: ' + outcome.status);
        const errorData = { status: outcome.status, message: outcome.message || 'Request failed', options: Options };
        if (outcome.timedOut) {
            errorData.timedOut = true;
        }
        if (outcome.aborted) {
            errorData.aborted = true;
        }
        body.classList.add('awm-ajax-failed');
        safeCall(Options.errorCallback, [errorData]);
        emit('awm_ajax_call_error', errorData);
        setTimeout(() => body.classList.remove('awm-ajax-failed'), 300);
        return errorData;
    }
    let data = outcome.data;
    // Only objects can carry the element reference (a JSON string response cannot).
    if (Options.element && data !== null && typeof data === 'object') {
        data.element = Options.element;
    }
    body.classList.add('awm-ajax-succeeded');
    safeCall(Options.callback, [data, Options]);
    emit('awm_ajax_call_callback', { response: data, options: Options });
    setTimeout(() => body.classList.remove('awm-ajax-succeeded'), 300);
    return data;
}

/**
 * AJAX call (legacy signature). Options: method, data, url, headers (`[{header,value}]` or object),
 * callback, errorCallback (function or global name; now called for every failed request: 4xx, 5xx,
 * network, timeout, abort), element, loading, loadingAutoHide, plus `timeout` (ms, default 120000, 0 = none),
 * `signal` (AbortSignal), `credentials` (default 'same-origin').
 *
 * @param {Object} options Request options.
 * @return {Promise<*>&{abort: function(): void}|boolean} Promise resolving with the parsed response (or the error
 *         object); it also has `abort()`. `false` when the URL is invalid or the setup failed.
 */
export function awm_ajax_call(options) {
    try {
        const Options = mergeOptions(options);
        const target = resolveUrl(Options.url);
        if (!target) {
            console.error('[AWM AJAX] Invalid request URL:', Options.url);
            return false;
        }
        const controller = new AbortController();
        if (Options.signal) {
            if (Options.signal.aborted) {
                controller.abort();
            } else {
                Options.signal.addEventListener('abort', () => controller.abort(), { once: true });
            }
        }
        document.body.classList.add('awm-ajax-started');
        emit('awm_ajax_started', { options: Options });
        if (Options.loading && typeof window.awm_show_loading === 'function') {
            window.awm_show_loading(Options.loading);
        }
        log('Initializing AJAX request', { method: Options.method, url: Options.url });
        const promise = execute(Options, target, controller).then((outcome) => {
            return settle(outcome, Options);
        });
        promise.abort = () => controller.abort();
        return promise;
    } catch (e) {
        console.error('[AWM AJAX] Critical error initializing AJAX call:', e);
        return false;
    }
}

/**
 * Legacy AJAX GET call.
 *
 * @deprecated Use awm_ajax_call() with method 'GET'.
 * @param {string} url Target URL.
 * @param {string|Function} js_callback Success callback (global function name or function).
 * @return {Promise<*>|boolean} See awm_ajax_call().
 */
export function awm_js_ajax_call(url, js_callback) {
    return awm_ajax_call({ method: 'GET', url, callback: js_callback });
}
