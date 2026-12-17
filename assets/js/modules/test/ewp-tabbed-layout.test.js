/**
 * Tests for the tabbed layout module's pure helpers.
 */
import { parseName, collectMeta, saveSection, setDirty, onSave } from '../ewp-tabbed-layout';

const cardHtml =
    '<div class="ewp-layout" data-ewp-rest-url="/r" data-ewp-rest-nonce="n" data-ewp-msg-saved="Saved." data-ewp-msg-error="Err"><div class="ewp-snackbar" hidden></div>' +
    '<section class="ewp-card" data-ewp-section="box"><input name="title" value="A"><input type="checkbox" name="flag" value="1">' +
    '<input name="nested[one][two]" value="x"><input type="checkbox" name="multi[]" value="a" checked><input type="checkbox" name="multi[]" value="b" checked>' +
    '<input type="hidden" name="awm_custom_meta[]" value="title"><input type="hidden" name="awm_custom_meta[]" value="flag">' +
    '<div class="ewp-card__footer" hidden><button data-ewp-section-save>Save</button></div></section></div>';

describe('parseName', () => {
    it('splits bracket names into a path', () => {
        expect(parseName('a')).toEqual(['a']);
        expect(parseName('a[b][c]')).toEqual(['a', 'b', 'c']);
        expect(parseName('a[]')).toEqual(['a', '']);
    });
});

describe('collectMeta', () => {
    beforeEach(() => {
        document.body.innerHTML = cardHtml;
    });

    it('builds nested values, arrays and sends announced-but-empty keys as an empty string', () => {
        const meta = collectMeta(document.querySelector('.ewp-card'));
        expect(meta.title).toBe('A');
        expect(meta.nested).toEqual({ one: { two: 'x' } });
        expect(meta.multi).toEqual(['a', 'b']);
        expect(meta.flag).toBe('');
        expect(meta.awm_custom_meta).toBeUndefined();
    });
});

describe('saveSection / onSave', () => {
    beforeEach(() => {
        document.body.innerHTML = cardHtml;
    });

    it('posts section and meta with the REST nonce and returns the message', async () => {
        const fetcher = jest.fn().mockResolvedValue({ ok: true, json: () => Promise.resolve({ message: 'Done' }) });
        const result = await saveSection('/r', 'n', 'box', { a: 1 }, fetcher);
        expect(fetcher).toHaveBeenCalledWith('/r', expect.objectContaining({ method: 'POST', headers: expect.objectContaining({ 'X-WP-Nonce': 'n' }), body: JSON.stringify({ section: 'box', meta: { a: 1 } }) }));
        expect(result).toEqual({ ok: true, message: 'Done' });
    });

    it('clears the dirty state after a successful save and keeps it after a failure', async () => {
        const layout = document.querySelector('.ewp-layout');
        const card = document.querySelector('.ewp-card');
        setDirty(card, true);
        expect(card.querySelector('.ewp-card__footer').hidden).toBe(false);
        await onSave(layout, card, jest.fn().mockResolvedValue({ ok: true, json: () => Promise.resolve({ message: 'Saved!' }) }));
        expect(card.querySelector('.ewp-card__footer').hidden).toBe(true);
        expect(layout.querySelector('.ewp-snackbar').textContent).toBe('Saved!');
        await onSave(layout, card, jest.fn().mockResolvedValue({ ok: false, json: () => Promise.resolve({ message: 'No' }) }));
        expect(card.classList.contains('is-dirty')).toBe(true);
        expect(layout.querySelector('.ewp-snackbar').classList.contains('is-error')).toBe(true);
    });
});
