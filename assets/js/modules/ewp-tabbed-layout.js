/**
 * Tabbed edit layout module (docs/tabbed-layout.md).
 *
 * Lazy-loaded by the Dynamic Asset Loader when `.ewp-layout` is on the page (registered in
 * Extend_WP::register_content_form_assets()). Per card (`[data-ewp-section]`): shows the card's Save
 * button only while a field in it changed, posts that card's fields to the content type's REST route
 * (`data-ewp-rest-url` on the layout, cookie auth with the `data-ewp-rest-nonce` nonce) and reports the
 * result in the snackbar. Also drives the "More actions" menu. No whole-page form post.
 */

const SNACKBAR_MS = 4000;

/**
 * Parses a form field name (`key`, `key[a][b]`, `key[]`) into its path.
 *
 * @param {string} name Field name.
 * @return {string[]} Path segments; an empty segment stands for `[]` (push).
 */
export function parseName(name) {
    const head = String(name).split('[')[0];
    const rest = String(name).slice(head.length);
    const parts = [head];
    rest.replace(/\[([^\]]*)\]/g, (match, part) => {
        parts.push(part);
        return match;
    });
    return parts;
}

/**
 * Sets a value at a parsed path inside an object, creating arrays for empty segments.
 *
 * @param {Object} target Object to fill.
 * @param {string[]} path Path from parseName().
 * @param {*} value Value to store.
 * @return {void}
 */
export function setPath(target, path, value) {
    let node = target;
    path.forEach((part, index) => {
        const last = index === path.length - 1;
        const nextIsPush = !last && path[index + 1] === '';
        if (part === '') {
            // `[]`: push the value (or a container for the rest of the path).
            if (last) {
                node.push(value);
            }
            return;
        }
        if (last) {
            node[part] = value;
            return;
        }
        if (node[part] === undefined || typeof node[part] !== 'object') {
            node[part] = nextIsPush ? [] : {};
        }
        node = node[part];
    });
}

/**
 * Collects the values of the fields of one card as the `meta` object of the section route.
 * Keys the card announces with `awm_custom_meta[]` but that carry no value (an unchecked checkbox, an empty
 * multi select) are sent as an empty string so the save clears them, like the classic form post does.
 *
 * @param {HTMLElement} card The card element.
 * @return {Object} Values keyed by meta key.
 */
export function collectMeta(card) {
    const meta = {};
    const keys = [];
    card.querySelectorAll('input, select, textarea').forEach((field) => {
        if (!field.name || field.disabled) {
            return;
        }
        if (field.name === 'awm_custom_meta[]') {
            keys.push(field.value);
            return;
        }
        if ((field.type === 'checkbox' || field.type === 'radio') && !field.checked) {
            return;
        }
        if (field.type === 'select-multiple') {
            Array.prototype.forEach.call(field.selectedOptions, (option) => setPath(meta, parseName(field.name.replace(/\[\]$/, '') + '[]'), option.value));
            return;
        }
        setPath(meta, parseName(field.name), field.value);
    });
    keys.forEach((key) => {
        if (!(key in meta)) {
            meta[key] = '';
        }
    });
    return meta;
}

/**
 * Posts one section to the REST route.
 *
 * @param {string} url Section route (with the item id).
 * @param {string} nonce `wp_rest` nonce.
 * @param {string} section Section (metabox) key.
 * @param {Object} meta Values from collectMeta().
 * @param {Function} fetcher fetch implementation (injected for tests).
 * @return {Promise<{ok: boolean, message: string}>} Outcome with the message for the snackbar.
 */
export async function saveSection(url, nonce, section, meta, fetcher = window.fetch.bind(window)) {
    const response = await fetcher(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
        body: JSON.stringify({ section, meta }),
    });
    const body = await response.json().catch(() => ({}));
    const data = body && body.data && body.data.message ? body.data : body;
    return { ok: response.ok, message: (data && data.message) || '' };
}

/**
 * Shows a message in the snackbar for a few seconds.
 *
 * @param {HTMLElement} layout The `.ewp-layout` element.
 * @param {string} message Text.
 * @param {boolean} isError Whether to style it as an error.
 * @return {void}
 */
export function notify(layout, message, isError = false) {
    const bar = layout.querySelector('.ewp-snackbar');
    if (!bar || !message) {
        return;
    }
    bar.textContent = message;
    bar.classList.toggle('is-error', isError);
    bar.hidden = false;
    clearTimeout(bar.ewpTimer);
    bar.ewpTimer = setTimeout(() => {
        bar.hidden = true;
    }, SNACKBAR_MS);
}

/**
 * Marks a card dirty (shows its Save button).
 *
 * @param {HTMLElement} card Card element.
 * @param {boolean} dirty Dirty state.
 * @return {void}
 */
export function setDirty(card, dirty) {
    card.classList.toggle('is-dirty', dirty);
    const footer = card.querySelector('.ewp-card__footer');
    if (footer) {
        footer.hidden = !dirty;
    }
}

/**
 * Saves the card behind a clicked Save button.
 *
 * @param {HTMLElement} layout The `.ewp-layout` element.
 * @param {HTMLElement} card The card.
 * @param {Function} fetcher fetch implementation.
 * @return {Promise<void>}
 */
export async function onSave(layout, card, fetcher = window.fetch.bind(window)) {
    const button = card.querySelector('[data-ewp-section-save]');
    button.disabled = true;
    notify(layout, layout.dataset.ewpMsgSaving);
    try {
        const result = await saveSection(layout.dataset.ewpRestUrl, layout.dataset.ewpRestNonce, card.dataset.ewpSection, collectMeta(card), fetcher);
        notify(layout, result.ok ? result.message || layout.dataset.ewpMsgSaved : result.message || layout.dataset.ewpMsgError, !result.ok);
        setDirty(card, !result.ok);
    } catch (e) {
        notify(layout, layout.dataset.ewpMsgError, true);
    }
    button.disabled = false;
}

/**
 * Wires the "More actions" menu: toggle on click, close on outside click or Escape.
 *
 * @param {HTMLElement} layout The `.ewp-layout` element.
 * @return {void}
 */
export function initMenu(layout) {
    layout.querySelectorAll('[data-ewp-menu]').forEach((menu) => {
        const toggle = menu.querySelector('[data-ewp-menu-toggle]');
        const list = menu.querySelector('.ewp-menu__list');
        const set = (open) => {
            list.hidden = !open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        toggle.addEventListener('click', () => set(list.hidden));
        document.addEventListener('click', (event) => {
            if (!menu.contains(event.target)) {
                set(false);
            }
        });
        menu.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                set(false);
                toggle.focus();
            }
        });
    });
}

/**
 * Wires one layout: dirty tracking and section saves.
 *
 * @param {HTMLElement} layout The `.ewp-layout` element.
 * @return {void}
 */
export function initLayout(layout) {
    initMenu(layout);
    layout.querySelectorAll('[data-ewp-section]').forEach((card) => {
        const markDirty = () => setDirty(card, true);
        card.addEventListener('input', markDirty);
        card.addEventListener('change', markDirty);
        card.querySelector('[data-ewp-section-save]').addEventListener('click', () => onSave(layout, card));
    });
}

/**
 * Wires every layout on the page.
 *
 * @return {void}
 */
function init() {
    document.querySelectorAll('.ewp-layout').forEach(initLayout);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
