/**
 * Tab field actions (case `awm_tab`, and the tab bar of the tabbed edit layout).
 *
 * Pure helpers behind `awm_open_tab()`, the delegated `data-ewp-action="open-tab"` listener,
 * arrow-key navigation and the URL-hash memory. Kept free of side effects on import so they can be unit tested.
 */

const HASH_PREFIX = 'tab-';

/**
 * Switches to one tab. Only the tab set (`.awm-tab-wrapper`) of the clicked link is touched;
 * without a wrapper the whole document is used (legacy markup).
 *
 * @param {{currentTarget: HTMLElement}} evt Event-like object; `currentTarget` is the clicked `.awm_tablinks`.
 * @param {string} div Tab id (the panel is `<id>_content_tab`); surrounding whitespace is ignored.
 * @return {void}
 */
function openTab(evt, div) {
    const id = String(div).trim();
    const link = evt.currentTarget;
    const wrapper = link.closest('.awm-tab-wrapper');
    const contents = wrapper
        ? wrapper.querySelectorAll(':scope > .awm_tabcontent')
        : document.getElementsByClassName('awm_tabcontent');
    const links = wrapper
        ? wrapper.querySelectorAll(':scope > .awm-tab > .awm_tablinks')
        : document.getElementsByClassName('awm_tablinks');

    Array.prototype.forEach.call(contents, (content) => {
        content.hidden = true;
        content.style.display = 'none';
    });
    Array.prototype.forEach.call(links, (item) => {
        item.classList.remove('active');
        item.setAttribute('aria-selected', 'false');
        item.setAttribute('tabindex', '-1');
    });
    const panel = wrapper ? findPanel(contents, id) : document.getElementById(id + '_content_tab');
    if (panel) {
        panel.hidden = false;
        panel.style.display = 'block';
    }
    link.classList.add('active');
    link.setAttribute('aria-selected', 'true');
    link.setAttribute('tabindex', '0');
}

/**
 * Finds the panel of a tab among the panels of one tab set.
 *
 * @param {Iterable<HTMLElement>} contents Panels of the tab set.
 * @param {string} id Tab id.
 * @return {HTMLElement|null} The panel, or null.
 */
function findPanel(contents, id) {
    return Array.prototype.find.call(contents, (content) => content.id === id + '_content_tab') || null;
}

/**
 * Resolves a click target to a tab action.
 *
 * @param {EventTarget|null} target Click target.
 * @return {{link: HTMLElement, id: string}|null} The link and tab id, or null when the click is not on a tab link.
 */
function resolveTabAction(target) {
    if (!target || typeof target.closest !== 'function') {
        return null;
    }
    const link = target.closest('[data-ewp-action="open-tab"]');
    if (!link) {
        return null;
    }
    return { link, id: link.getAttribute('data-ewp-tab') || '' };
}

/**
 * Delegated click handler for tab links.
 *
 * @param {Event} event Click event.
 * @param {Function} open Opener with the `awm_open_tab(evt, id)` signature.
 * @return {boolean} True when the click was handled.
 */
function handleTabClick(event, open) {
    const action = resolveTabAction(event.target);
    if (!action) {
        return false;
    }
    open({ currentTarget: action.link }, action.id);
    rememberTab(action.id);
    return true;
}

/**
 * Index of the tab a navigation key moves to (WAI-ARIA tabs pattern, horizontal).
 *
 * @param {string} key KeyboardEvent.key.
 * @param {number} current Index of the focused tab.
 * @param {number} count Number of tabs.
 * @return {number} Target index, or -1 when the key does not navigate.
 */
function nextTabIndex(key, current, count) {
    if (count < 1) {
        return -1;
    }
    switch (key) {
        case 'ArrowRight':
            return (current + 1) % count;
        case 'ArrowLeft':
            return (current - 1 + count) % count;
        case 'Home':
            return 0;
        case 'End':
            return count - 1;
        default:
            return -1;
    }
}

/**
 * Delegated keydown handler: arrow keys, Home and End move focus to, and open, the neighbouring tab.
 *
 * @param {KeyboardEvent} event Keydown event.
 * @param {Function} open Opener with the `awm_open_tab(evt, id)` signature.
 * @return {boolean} True when the key was handled.
 */
function handleTabKeydown(event, open) {
    const action = resolveTabAction(event.target);
    if (!action) {
        return false;
    }
    const list = action.link.closest('[role="tablist"]');
    const tabs = list ? Array.prototype.slice.call(list.querySelectorAll('[role="tab"]')) : [];
    const target = nextTabIndex(event.key, tabs.indexOf(action.link), tabs.length);
    if (target < 0) {
        return false;
    }
    event.preventDefault();
    const next = tabs[target];
    next.focus();
    open({ currentTarget: next }, next.getAttribute('data-ewp-tab') || '');
    rememberTab(next.getAttribute('data-ewp-tab') || '');
    return true;
}

/**
 * Writes the open tab into the URL hash (`#tab-<id>`) without adding a history entry.
 *
 * @param {string} id Tab id.
 * @return {void}
 */
function rememberTab(id) {
    if (!id || !window.history || typeof window.history.replaceState !== 'function') {
        return;
    }
    window.history.replaceState(window.history.state, '', '#' + HASH_PREFIX + id);
}

/**
 * Tab id named by a URL hash.
 *
 * @param {string} hash Location hash (`#tab-<id>`).
 * @return {string} The id, or '' when the hash is not a tab hash.
 */
function tabFromHash(hash) {
    const value = String(hash || '').replace(/^#/, '');
    return value.indexOf(HASH_PREFIX) === 0 ? decodeURIComponent(value.slice(HASH_PREFIX.length)) : '';
}

/**
 * Opens the tab named by the URL hash, when a tab link with that id exists.
 *
 * @param {Function} open Opener with the `awm_open_tab(evt, id)` signature.
 * @param {string} hash Location hash.
 * @param {ParentNode} root Where to look (default: document).
 * @return {boolean} True when a tab was opened.
 */
function openTabFromHash(open, hash, root = document) {
    const id = tabFromHash(hash);
    if (!id) {
        return false;
    }
    const link = Array.prototype.find.call(
        root.querySelectorAll('[data-ewp-action="open-tab"]'),
        (item) => item.getAttribute('data-ewp-tab') === id
    );
    if (!link) {
        return false;
    }
    open({ currentTarget: link }, id);
    return true;
}

export { openTab, resolveTabAction, handleTabClick, handleTabKeydown, nextTabIndex, tabFromHash, openTabFromHash };
