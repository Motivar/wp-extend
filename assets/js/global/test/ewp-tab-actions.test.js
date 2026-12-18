/**
 * Tests for the tab field actions.
 */
import { openTab, resolveTabAction, handleTabClick, handleTabKeydown, nextTabIndex, tabFromHash, openTabFromHash } from '../ewp-tab-actions';

const tabSet = (a, b) =>
    '<div class="awm-tab-wrapper">' +
    `<div class="awm-tab" role="tablist"><button type="button" role="tab" id="${a}_tab" class="awm_tablinks awm-tab-show active" aria-selected="true" tabindex="0" data-ewp-action="open-tab" data-ewp-tab="${a}"><b>A</b></button>` +
    `<button type="button" role="tab" id="${b}_tab" class="awm_tablinks" aria-selected="false" tabindex="-1" data-ewp-action="open-tab" data-ewp-tab="${b}">B</button></div>` +
    `<div id="${a}_content_tab" class="awm_tabcontent" role="tabpanel"></div>` +
    `<div id="${b}_content_tab" class="awm_tabcontent" role="tabpanel" hidden></div></div>`;

describe('openTab', () => {
    beforeEach(() => {
        document.body.innerHTML = tabSet('one', 'two') + tabSet('three', 'four');
    });

    it('only touches the tab set of the clicked link', () => {
        openTab({ currentTarget: document.getElementById('two_tab') }, 'two');
        expect(document.getElementById('two_content_tab').hidden).toBe(false);
        expect(document.getElementById('one_content_tab').hidden).toBe(true);
        expect(document.getElementById('one_content_tab').style.display).toBe('none');
        expect(document.getElementById('two_content_tab').style.display).toBe('block');
        expect(document.getElementById('one_tab').className).not.toContain('active');
        expect(document.getElementById('one_tab').getAttribute('aria-selected')).toBe('false');
        expect(document.getElementById('two_tab').className).toContain('active');
        expect(document.getElementById('two_tab').getAttribute('aria-selected')).toBe('true');
        expect(document.getElementById('two_tab').getAttribute('tabindex')).toBe('0');
        // second set untouched
        expect(document.getElementById('three_content_tab').hidden).toBe(false);
        expect(document.getElementById('three_tab').className).toContain('active');
    });

    it('trims the id and works without a wrapper (document scope)', () => {
        document.body.innerHTML =
            '<div id="x_tab" class="awm_tablinks active"></div><div id="x_content_tab" class="awm_tabcontent"></div><div id="y_content_tab" class="awm_tabcontent" style="display:block"></div>';
        openTab({ currentTarget: document.getElementById('x_tab') }, ' x ');
        expect(document.getElementById('x_content_tab').hidden).toBe(false);
        expect(document.getElementById('y_content_tab').hidden).toBe(true);
    });
});

describe('openTab with an old stylesheet (.awm_tabcontent{display:none})', () => {
    it('shows the open panel through an inline display:block', () => {
        document.head.innerHTML = '<style>.awm_tabcontent{display:none}</style>';
        document.body.innerHTML = tabSet('one', 'two');
        openTab({ currentTarget: document.getElementById('two_tab') }, 'two');
        const open = document.getElementById('two_content_tab');
        const closed = document.getElementById('one_content_tab');
        expect(open.hidden).toBe(false);
        expect(open.style.display).toBe('block');
        expect(closed.hidden).toBe(true);
        expect(closed.style.display).toBe('none');
        // inline style beats the class rule
        expect(window.getComputedStyle(open).display).toBe('block');
        expect(window.getComputedStyle(closed).display).toBe('none');
        document.head.innerHTML = '';
    });
});

describe('resolveTabAction / handleTabClick', () => {
    beforeEach(() => {
        document.body.innerHTML = tabSet('one', 'two');
    });

    it('resolves a click on a child of the link to the link and its tab id', () => {
        const action = resolveTabAction(document.querySelector('#one_tab b'));
        expect(action.link.id).toBe('one_tab');
        expect(action.id).toBe('one');
    });

    it('ignores other targets', () => {
        expect(resolveTabAction(document.body)).toBeNull();
        expect(resolveTabAction(null)).toBeNull();
    });

    it('calls the opener with the link as currentTarget', () => {
        const open = jest.fn();
        const link = document.getElementById('two_tab');
        expect(handleTabClick({ target: link }, open)).toBe(true);
        expect(open).toHaveBeenCalledWith({ currentTarget: link }, 'two');
        expect(handleTabClick({ target: document.body }, open)).toBe(false);
        expect(open).toHaveBeenCalledTimes(1);
    });
});

describe('keyboard navigation', () => {
    beforeEach(() => {
        document.body.innerHTML = tabSet('one', 'two');
    });

    it('maps keys to tab indexes with wrap-around', () => {
        expect(nextTabIndex('ArrowRight', 1, 2)).toBe(0);
        expect(nextTabIndex('ArrowLeft', 0, 2)).toBe(1);
        expect(nextTabIndex('Home', 1, 3)).toBe(0);
        expect(nextTabIndex('End', 0, 3)).toBe(2);
        expect(nextTabIndex('a', 0, 3)).toBe(-1);
        expect(nextTabIndex('ArrowRight', 0, 0)).toBe(-1);
    });

    it('opens and focuses the next tab on ArrowRight', () => {
        const open = jest.fn();
        const event = { target: document.getElementById('one_tab'), key: 'ArrowRight', preventDefault: jest.fn() };
        expect(handleTabKeydown(event, open)).toBe(true);
        expect(event.preventDefault).toHaveBeenCalled();
        expect(open).toHaveBeenCalledWith({ currentTarget: document.getElementById('two_tab') }, 'two');
        expect(document.activeElement.id).toBe('two_tab');
    });

    it('ignores other keys and other targets', () => {
        const open = jest.fn();
        expect(handleTabKeydown({ target: document.getElementById('one_tab'), key: 'x', preventDefault: jest.fn() }, open)).toBe(false);
        expect(handleTabKeydown({ target: document.body, key: 'ArrowRight', preventDefault: jest.fn() }, open)).toBe(false);
        expect(open).not.toHaveBeenCalled();
    });
});

describe('URL hash', () => {
    beforeEach(() => {
        document.body.innerHTML = tabSet('one', 'two');
    });

    it('reads the tab id out of #tab-<id>', () => {
        expect(tabFromHash('#tab-two')).toBe('two');
        expect(tabFromHash('#other')).toBe('');
        expect(tabFromHash('')).toBe('');
    });

    it('opens the tab named by the hash, and only an existing one', () => {
        const open = jest.fn();
        expect(openTabFromHash(open, '#tab-two')).toBe(true);
        expect(open).toHaveBeenCalledWith({ currentTarget: document.getElementById('two_tab') }, 'two');
        expect(openTabFromHash(open, '#tab-missing')).toBe(false);
        expect(openTabFromHash(open, '')).toBe(false);
    });

    it('remembers the clicked tab in the hash', () => {
        handleTabClick({ target: document.getElementById('two_tab') }, jest.fn());
        expect(window.location.hash).toBe('#tab-two');
    });
});
