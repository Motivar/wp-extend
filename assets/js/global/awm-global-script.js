/**
 * AWM Global Script - Core Module
 * Smart loader that dynamically imports feature modules based on DOM presence
 * Optimized for performance with lazy-loading of non-essential features
 */

import { awm_ajax_call, awm_js_ajax_call, awm_serialize_data } from './ewp-ajax.js';
import { openTab, handleTabClick, handleTabKeydown, openTabFromHash } from './ewp-tab-actions.js';

/**
 * Set webpack public path dynamically based on the script's location
 * This ensures chunks are loaded from the correct path regardless of where the plugin is installed
 * Chunks are in /build/ directory, script is in /build/global/, so we need to go up one level
 */
if (typeof __webpack_public_path__ !== 'undefined') {
    // Prefer the server-provided absolute build URL. Robust against WP Rocket
    // minify/combine, which rewrites the entry script URL into the cache dir.
    if (typeof awmGlobals !== 'undefined' && awmGlobals.buildUrl) {
        __webpack_public_path__ = awmGlobals.buildUrl;
    } else {
        const scriptTag = document.currentScript || document.querySelector('script[src*="awm-global-script"]');
        if (scriptTag && scriptTag.src) {
            const scriptUrl = new URL(scriptTag.src);
            const scriptPath = scriptUrl.href.substring(0, scriptUrl.href.lastIndexOf('/') + 1);
            __webpack_public_path__ = scriptPath.replace(/\/global\/$/, '/');
        }
    }
}

/**
 * Global queue for deferred callbacks
 * Stores callbacks that are triggered before their functions are loaded
 * Used by Dynamic Asset Loader to execute callbacks after scripts load
 */
window.awmDeferredCallbacks = window.awmDeferredCallbacks || [];

/**
 * Serialize all form data into a query string or object
 * (c) 2018 Chris Ferdinandi, MIT License, https://gomakethings.com
 * @param  {Node}    form           The form to serialize
 * @param  {Boolean} returnAsObject If true, return as an object; otherwise, return as a query string
 * @return {String|Object}          The serialized form data
 */
function ewp_jsVanillaSerialize(form, returnAsObject = false) {
    // Setup our serialized data
    var serialized = [];
    var exclude = ['option_page', 'action', '_wpnonce', '_wp_http_referer'];
    if (form) {
        var loopData = form.querySelectorAll('input, select, checkbox, textarea');
        // Loop through each field in the form

        if (form.elements) {
            loopData = form.elements;
        }
        for (var i = 0; i < loopData.length; i++) {
            var field = loopData[i];

            // Don't serialize fields without a name, submits, buttons, file and reset inputs, and disabled fields
            if (!field.name ||
                field.disabled ||
                field.type === "file" ||
                field.type === "reset" ||
                field.type === "submit" ||
                field.type === "button" ||
                exclude.includes(field.name)
            )
                continue;

            // If a multi-select, get all selections
            if (field.type === "select-multiple") {
                for (var n = 0; n < field.options.length; n++) {
                    if (!field.options[n].selected) continue;
                    serialized.push(
                        encodeURIComponent(field.name) +
                        "=" +
                        encodeURIComponent(field.options[n].value)
                    );
                }
            }

            // Convert field data to a query string
            else if (
                (field.type !== "checkbox" && field.type !== "radio") ||
                field.checked
            ) {
                serialized.push(
                    encodeURIComponent(field.name) + "=" + encodeURIComponent(field.value)
                );
            }

        }
    }
    // Convert serialized data to an object if returnAsObject is true
    if (returnAsObject) {
        var serializedObject = {};
        serialized.forEach(function (item) {
            var pair = item.split('=');
            var key = decodeURIComponent(pair[0]);
            var value = decodeURIComponent(pair[1] || '');
            // Own keys only: a field named "constructor"/"__proto__" must not touch the prototype chain.
            if (key === '__proto__') {
                return;
            }
            if (Object.prototype.hasOwnProperty.call(serializedObject, key)) {
                // Handle multiple values for the same key (e.g., checkboxes)
                if (!Array.isArray(serializedObject[key])) {
                    serializedObject[key] = [serializedObject[key]];
                }
                serializedObject[key].push(value);
            } else {
                serializedObject[key] = value;
            }
        });
        return serializedObject;
    }

    return serialized; // Return as a query string array if returnAsObject is false
}

/**
 * Wrapper for legacy AJAX GET calls
 */
function jsVanillaSerialize(form, returnAsObject = false) {
    return ewp_jsVanillaSerialize(form, returnAsObject);
}


/**
 * Show loading spinner in target element
 * 
 * @param {string} selector - CSS selector for target element
 * @since 1.0.0
 */
function awm_show_loading(selector) {
    if (!selector) return;

    // Get spinner HTML from localized data with fallback
    const spinnerHtml = (typeof awmGlobals !== 'undefined' && awmGlobals.spinnerHtml)
        ? awmGlobals.spinnerHtml
        : '<div class="awm-ajax-spinner"><div class="bounce1"></div><div class="bounce2"></div><div class="bounce3"></div></div>';

    const elements = document.querySelectorAll(selector);
    elements.forEach(function (element) {
        element.innerHTML = spinnerHtml;
        element.style.display = 'block';
        // Fade in effect
        element.style.opacity = '0';
        setTimeout(function () {
            element.style.transition = 'opacity 0.3s';
            element.style.opacity = '1';
        }, 10);
    });
}

/**
 * Hide loading spinner from target element
 * 
 * @param {string} selector - CSS selector for target element
 * @since 1.0.0
 */
function awm_hide_loading(selector) {
    if (!selector) return;

    const elements = document.querySelectorAll(selector);
    elements.forEach(function (element) {
        // Fade out effect
        element.style.transition = 'opacity 0.3s';
        element.style.opacity = '0';
        setTimeout(function () {
            element.style.display = 'none';
            element.innerHTML = '';
        }, 300);
    });
}

/**
 * Open tab functionality. Scoped to the tab set of the clicked link.
 *
 * @param {{currentTarget: HTMLElement}} evt Event-like object carrying the clicked link.
 * @param {string} div Tab id.
 * @return {void}
 */
function awm_open_tab(evt, div) {
    openTab(evt, div);
}

// Delegated listener for [data-ewp-action="open-tab"] (templates/fields/tabs.php).
document.addEventListener('click', (event) => handleTabClick(event, (evt, id) => window.awm_open_tab(evt, id)));
// Arrow keys / Home / End between tabs, and the open tab remembered in the URL hash (#tab-<id>).
document.addEventListener('keydown', (event) => handleTabKeydown(event, (evt, id) => window.awm_open_tab(evt, id)));
const openHashTab = () => openTabFromHash((evt, id) => window.awm_open_tab(evt, id), window.location.hash);
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', openHashTab);
} else {
    openHashTab();
}
window.addEventListener('hashchange', openHashTab);

// Initialize custom image uploader if present
if (document.getElementsByClassName("awm_custom_image_image_uploader_field-show").length) {
    var clickables = document.getElementsByClassName("awm-tab-show");
    clickables[0].click()
}

/**
 * Smart initialization function
 * Detects which features are needed and dynamically imports modules
 */
async function awm_init_inputs() {
    const modulePromises = [];

    // Load inputs module if form content exists (selects, checkboxes, callbacks, etc.)
    if (document.querySelector('.awm-show-content')) {
        modulePromises.push(
            import(/* webpackChunkName: "awm-inputs-module" */ '@modules/awm-inputs-module.js').then(m => {
                // Expose all input module functions globally for backwards compatibility
                window.awm_create_calendar = m.awm_create_calendar;
                window.awmMultipleCheckBox = m.awmMultipleCheckBox;
                window.awmSelectrBoxes = m.awmSelectrBoxes;
                window.awm_selectr_box = m.awm_selectr_box;
                window.awmCallbacks = m.awmCallbacks;
                window.awmShowInputs = m.awmShowInputs;
                window.awm_auto_fill_inputs = m.awm_auto_fill_inputs;
                window.awm_toggle_password = m.awm_toggle_password;
                window.awm_ensure_disabled_inputs = m.awm_ensure_disabled_inputs;
                window.awm_timestamp = m.awm_timestamp;

                // Initialize all input features
                m.awm_create_calendar();
                m.awmMultipleCheckBox();
                m.awmSelectrBoxes();
                m.awmCallbacks();
                m.awmShowInputs();
                m.awm_auto_fill_inputs();
                m.awm_toggle_password();
                m.awm_ensure_disabled_inputs();
            }).catch(err => console.error('[AWM] Error loading inputs module:', err))
        );

        modulePromises.push(
            import(/* webpackChunkName: "awm-forms-module" */ '@modules/awm-forms-module.js').then(m => {
                // Expose module functions globally for backwards compatibility
                window.awmInitForms = m.awmInitForms;
                window.awmCheckValidation = m.awmCheckValidation;
                window.awmShowError = m.awmShowError;
                m.awmInitForms();
            }).catch(err => console.error('[AWM] Error loading forms module:', err))
        );
    }

    // Check for repeaters
    if (document.querySelector('.awm-repeater')) {
        modulePromises.push(
            import(/* webpackChunkName: "awm-repeater-module" */ '@modules/awm-repeater-module.js').then(m => {
                // Expose module functions globally for backwards compatibility
                window.repeater = m.repeater;
                window.ewp_repeater_clone_row = m.ewp_repeater_clone_row;
                window.awm_repeater_order = m.awm_repeater_order;
            }).catch(err => console.error('[AWM] Error loading repeater module:', err))
        );
    }

    // Check for TinyMCE editors
    if (document.querySelector('textarea.wp-editor-area')) {
        modulePromises.push(
            import(/* webpackChunkName: "awm-tinymce-module" */ '@modules/awm-tinymce-module.js').then(m => {
                // Expose module functions globally for backwards compatibility
                window.awm_initialize_repeater_wp_editor = m.awm_initialize_repeater_wp_editor;
                window.awm_get_tinymce_args = m.awm_get_tinymce_args;
                m.initTinyMCEEditors();
            }).catch(err => console.error('[AWM] Error loading TinyMCE module:', err))
        );
    }

    // Check for object_id_filter fields
    if (document.querySelector('.awm-object-id-filter-wrap')) {
        modulePromises.push(
            import(/* webpackChunkName: "awm-object-id-filter-module" */ '@modules/awm-object-id-filter-module.js').then(m => {
                window.initObjectIdFilters = m.initObjectIdFilters;
                m.initObjectIdFilters();
            }).catch(err => console.error('[AWM] Error loading object ID filter module:', err))
        );
    }


    // Wait for all needed modules to load and initialize
    if (modulePromises.length > 0) {
        await Promise.all(modulePromises);
        // Execute any callbacks queued by external plugins
        if (typeof window.awmExecuteReadyCallbacks === 'function') {
            window.awmExecuteReadyCallbacks();
        }
    }
}


    // DOM already loaded (e.g., script loaded after DOMContentLoaded)
awm_init_inputs();



// Expose critical functions globally for admin scripts and backwards compatibility
window.ewp_jsVanillaSerialize = ewp_jsVanillaSerialize;
window.awm_serialize_data = awm_serialize_data;
window.awm_ajax_call = awm_ajax_call;
window.awm_open_tab = awm_open_tab;
window.awm_js_ajax_call = awm_js_ajax_call;
window.jsVanillaSerialize = jsVanillaSerialize;
window.awm_init_inputs = awm_init_inputs;
window.awm_show_loading = awm_show_loading;
window.awm_hide_loading = awm_hide_loading;

/**
 * Wait for a module function to be available on the window object
 * Useful for external plugins that need to use AWM functions
 * 
 * @param {string} functionName - Name of the function to wait for
 * @param {number} timeout - Maximum time to wait in milliseconds (default: 5000)
 * @returns {Promise} Resolves when function is available, rejects on timeout
 */
window.awmWaitForFunction = function (functionName, timeout = 5000) {
    return new Promise((resolve, reject) => {
        const startTime = Date.now();
        const checkInterval = 50;

        const check = () => {
            if (typeof window[functionName] === 'function') {
                resolve(window[functionName]);
                return;
            }

            if (Date.now() - startTime > timeout) {
                reject(new Error(`Function "${functionName}" not available after ${timeout}ms`));
                return;
            }

            setTimeout(check, checkInterval);
        };

        check();
    });
};

/**
 * Queue for external plugin code that needs to run after AWM modules load
 * External plugins can use: window.awmOnReady(callback)
 */
window.awmReadyCallbacks = [];
window.awmOnReady = function (callback) {
    if (typeof callback !== 'function') {
        console.error('[AWM] awmOnReady: callback must be a function');
        return;
    }

    // Check if critical functions are already loaded
    if (typeof window.awm_selectr_box === 'function' &&
        typeof window.repeater === 'function' &&
        typeof window.awm_create_calendar === 'function') {
        // Functions already loaded, execute immediately
        callback();
    } else {
        // Queue for later execution
        window.awmReadyCallbacks.push(callback);
    }
};

/**
 * Execute all queued callbacks when modules are ready
 * Called internally after all modules load
 */
window.awmExecuteReadyCallbacks = function () {
    while (window.awmReadyCallbacks.length > 0) {
        const callback = window.awmReadyCallbacks.shift();
        try {
            callback();
        } catch (error) {
            console.error('[AWM] Error in awmOnReady callback:', error);
        }
    }
};
