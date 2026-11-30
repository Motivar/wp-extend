/**
 * Tests for restoring saved content into repeater wp_editor instances.
 */
import { awm_set_editor_content } from '../awm-tinymce-module';

/**
 * Minimal stand-in for wp.editor.autop(): blank-line separated text to <p>.
 *
 * @param {string} text Raw text.
 * @return {string}
 */
const autop = (text) =>
    text
        .split(/\n\s*\n/)
        .map((chunk) => '<p>' + chunk.trim() + '</p>')
        .join('\n');

/**
 * Fake editor that, like the WordPress TinyMCE plugin, applies autop in
 * BeforeSetContent only when the call is flagged `load`.
 *
 * @return {Object}
 */
function fakeEditor() {
    return {
        html: '',
        setContent(content, args) {
            this.html = args && args.load ? autop(content) : content;
        },
    };
}

describe('awm_set_editor_content', () => {
    const saved = 'First <strong>bold</strong>\n\nSecond <a href="#">link</a>';

    it('keeps blank-line paragraphs as separate paragraphs', () => {
        const editor = fakeEditor();
        awm_set_editor_content(editor, saved);
        expect(editor.html).toBe('<p>First <strong>bold</strong></p>\n<p>Second <a href="#">link</a></p>');
    });

    it('goes through the editor load path', () => {
        const editor = { setContent: jest.fn() };
        awm_set_editor_content(editor, saved);
        expect(editor.setContent).toHaveBeenCalledWith(saved, { format: 'html', load: true });
    });
});
