/*
 * SPDX-License-Identifier: GPL-3.0-or-later
 * SPDX-FileCopyrightText: Lufox Digital GmbH
 */

/**
 * "Generate alt text" on images of netresearch/rte-ckeditor-image: the
 * CKEditor 5 build TYPO3 ships in EXT:rte_ckeditor and the real image plugin,
 * both read from the Composer vendor directory (vitest project "ckeditor" in
 * vitest.config.js). Only the request to the server is a double.
 *
 * Without `composer install` the files are missing and the tests are skipped.
 */
import { describe, it, expect, beforeAll, beforeEach, afterEach, vi } from 'vitest';
import { existsSync } from 'fs';
import { resolve } from 'path';

const vendor = resolve(__dirname, '../../../.Build/vendor');
const ckeditorBuild = `${vendor}/typo3/cms-rte-ckeditor/Resources/Public/Contrib/@ckeditor`;
const imagePlugin = `${vendor}/netresearch/rte-ckeditor-image/Resources/Public/JavaScript/Plugins/typo3image.js`;
const available = existsSync(`${ckeditorBuild}/ckeditor5-editor-classic.js`) && existsSync(imagePlugin);

/**
 * @param {string} name
 */
function ckeditorModule(name) {
    return import(/* @vite-ignore */ `${ckeditorBuild}/ckeditor5-${name}.js`);
}

const FILE = 'data-htmlarea-file-uid="42" data-htmlarea-file-table="sys_file"';
const BLOCK = `<p><img src="/fileadmin/tour/lighthouse.png" alt="" width="800" height="500" ${FILE}></p>`;
const INLINE = `<p>Before <img class="image-inline" src="/fileadmin/tour/lighthouse.png" alt="old" width="80" height="50" ${FILE}> after</p>`;
const LINKED = `<p><a href="t3://page?uid=1"><img src="/fileadmin/tour/lighthouse.png" alt="" width="800" height="500" ${FILE}></a></p>`;

/**
 * @param {string} html
 */
function parse(html) {
    return new DOMParser().parseFromString(html, 'text/html').body;
}

describe.skipIf(!available)('alternative text of an image of rte-ckeditor-image', () => {
    let modules;
    let Notification;
    let requests;
    let answer;
    let status;
    /** @type {Array<{destroy: function(): Promise<void>}>} */
    const editors = [];

    beforeAll(async () => {
        // CKEditor's toolbar measures itself; jsdom has no ResizeObserver.
        class NoResizeObserver {
            observe() {}
            unobserve() {}
            disconnect() {}
        }
        window.ResizeObserver = NoResizeObserver;
        globalThis.ResizeObserver = NoResizeObserver;
        globalThis.TYPO3 = { settings: { ajaxUrls: { tx_cowriter_vision: '/typo3/ajax/cowriter/vision' } } };

        modules = {
            ...(await ckeditorModule('editor-classic')),
            ...(await ckeditorModule('essentials')),
            ...(await ckeditorModule('paragraph')),
            ...(await ckeditorModule('html-support')),
            ...(await ckeditorModule('style')),
            ...(await ckeditorModule('widget')),
            Typo3Image: (await import(/* @vite-ignore */ imagePlugin)).default,
            Cowriter: (await import('../../../Resources/Public/JavaScript/Ckeditor/cowriter.js')).Cowriter,
        };
        Notification = (await import('@typo3/backend/notification.js')).default;
    });

    beforeEach(() => {
        vi.clearAllMocks();
        requests = [];
        status = 200;
        answer = { success: true, altText: 'White lighthouse "with" <red> stripes & sand' };
        globalThis.fetch = async (url, init) => {
            if (String(url).includes('/cowriter/vision')) {
                requests.push(JSON.parse(init.body));
                return { ok: status === 200, status, headers: new Headers(), json: async () => answer };
            }
            // The image plugin loads its labels from its backend route.
            return { ok: true, json: async () => ({ lang: {} }) };
        };
    });

    afterEach(async () => {
        while (editors.length > 0) {
            await editors.pop().destroy();
        }
    });

    /**
     * An editor with this content, its image selected as a click does it.
     *
     * @param {string} data
     */
    async function editorWithSelectedImage(data) {
        const element = document.createElement('div');
        document.body.appendChild(element);
        const editor = await modules.ClassicEditor.create(element, {
            licenseKey: 'GPL',
            plugins: [
                modules.Essentials,
                modules.Paragraph,
                modules.GeneralHtmlSupport,
                modules.Style,
                modules.WidgetToolbarRepository,
                modules.Cowriter,
                modules.Typo3Image,
            ],
            toolbar: ['cowriterVision'],
            htmlSupport: { allow: [{ name: 'img', attributes: true }] },
            typo3image: { routeUrl: '/typo3/rte/image?token=test' },
        });
        editors.push(editor);
        editor.setData(data);
        const image = Array.from(editor.model.createRangeIn(editor.model.document.getRoot()).getItems())
            .find((item) => /^(typo3image(Inline)?|htmlImg)$/.test(item.name ?? ''));
        expect(image).toBeDefined();
        editor.model.change((writer) => writer.setSelection(image, 'on'));

        return { editor, image };
    }

    /**
     * @param {object} editor
     */
    function clickTheButton(editor) {
        editor.ui.view.toolbar.items.find((item) => item.label === 'Cowriter - Generate alt text').fire('execute');
    }

    it.each([
        ['a block image', BLOCK, 'typo3image'],
        ['an image in a line of text', INLINE, 'typo3imageInline'],
        ['a linked image', LINKED, 'typo3image'],
    ])('sets the alternative text of %s and leaves the text alone', async (_name, data, modelName) => {
        const { editor, image } = await editorWithSelectedImage(data);
        expect(image.name).toBe(modelName);
        const textBefore = parse(editor.getData()).textContent;

        clickTheButton(editor);
        await vi.waitFor(() => expect(Notification.success).toHaveBeenCalled());

        expect(Notification.warning).not.toHaveBeenCalled();
        expect(requests).toEqual([{ imageUrl: '/fileadmin/tour/lighthouse.png', fileUid: 42 }]);

        // The editing area shows it at once, and the image stays selected.
        expect(editor.editing.view.getDomRoot().querySelector('img').alt).toBe('White lighthouse "with" <red> stripes & sand');
        expect(editor.model.document.selection.getSelectedElement()).toBe(image);

        // Saving and opening the record again keeps the text.
        const saved = editor.getData();
        editor.setData(saved);
        for (const html of [saved, editor.getData()]) {
            const body = parse(html);
            const found = body.querySelectorAll('img');
            expect(found).toHaveLength(1);
            expect(found[0].getAttribute('alt')).toBe('White lighthouse "with" <red> stripes & sand');
            expect(found[0].getAttribute('data-alt-override')).toBe('true');
            expect(found[0].getAttribute('data-htmlarea-file-uid')).toBe('42');
            expect(body.textContent).toBe(textBefore);
        }
    });

    it('takes the alternative text back with one undo step', async () => {
        const { editor } = await editorWithSelectedImage(INLINE);
        const before = editor.getData();
        const shown = () => editor.editing.view.getDomRoot().querySelector('img').alt;

        clickTheButton(editor);
        await vi.waitFor(() => expect(Notification.success).toHaveBeenCalled());
        expect(editor.getData()).not.toBe(before);

        editor.execute('undo');
        expect(editor.getData()).toBe(before);
        expect(shown()).toBe('old');

        editor.execute('redo');
        expect(shown()).toBe(answer.altText);
    });

    it.each([
        ['is deleted', (editor) => editor.execute('delete')],
        ['is replaced with the whole content', (editor) => editor.setData('<p>Something else</p>')],
        ['is gone with its editor', async (editor) => {
            editors.splice(editors.indexOf(editor), 1);
            await editor.destroy();
        }],
        // The editor element of TYPO3 13 does not call destroy().
        ['is gone with an editor that left the page', (editor) => editor.ui.view.element.remove()],
    ])('says so when the image %s while the request runs', async (_name, meanwhile) => {
        const { editor } = await editorWithSelectedImage(BLOCK);
        const text = answer;
        let send;
        answer = new Promise((resolve) => { send = resolve; });

        clickTheButton(editor);
        await vi.waitFor(() => expect(requests).toHaveLength(1));
        await meanwhile(editor);
        const isDestroyed = editor.state === 'destroyed';
        const before = isDestroyed ? null : editor.getData();
        send(text);
        await vi.waitFor(() => expect(Notification.warning).toHaveBeenCalled());

        expect(Notification.warning).toHaveBeenCalledWith('No alternative text set', 'The image was removed or replaced, or the editor was closed, before the answer arrived.', 5);
        expect(Notification.success).not.toHaveBeenCalled();
        expect(Notification.error).not.toHaveBeenCalled();
        if (!isDestroyed) {
            expect(editor.getData()).toBe(before);
        }
    });

    it('needs one undo step to bring back an image that was deleted while the request ran', async () => {
        const { editor } = await editorWithSelectedImage(BLOCK);
        const before = editor.getData();
        const text = answer;
        let send;
        answer = new Promise((resolve) => { send = resolve; });

        clickTheButton(editor);
        await vi.waitFor(() => expect(requests).toHaveLength(1));
        editor.execute('delete');
        expect(editor.getData()).not.toBe(before);
        send(text);
        await vi.waitFor(() => expect(Notification.warning).toHaveBeenCalled());

        editor.execute('undo');
        expect(editor.getData()).toBe(before);
    });

    it('leaves an image in the caption alone', async () => {
        const { editor, image } = await editorWithSelectedImage(
            `<figure class="image"><img src="/fileadmin/tour/lighthouse.png" alt="" width="800" height="500" ${FILE}><figcaption>Built by <img class="image-inline" src="/fileadmin/tour/logo.png" alt="Logo" width="20" height="20" data-htmlarea-file-uid="7" data-htmlarea-file-table="sys_file"></figcaption></figure>`,
        );
        expect(image.getAttribute('fileUid')).toBe('42');

        clickTheButton(editor);
        await vi.waitFor(() => expect(Notification.success).toHaveBeenCalled());

        const shown = Array.from(editor.editing.view.getDomRoot().querySelectorAll('img'));
        expect(shown.map((img) => img.alt)).toEqual([answer.altText, 'Logo']);
    });

    it('says so and changes nothing for an image that General HTML Support keeps', async () => {
        const { editor, image } = await editorWithSelectedImage('<p>Before <img src="https://example.com/photo.jpg" alt=""> after</p>');
        expect(image.name).toBe('htmlImg');
        const before = editor.getData();
        expect(before).toContain('src="https://example.com/photo.jpg"');

        clickTheButton(editor);
        await vi.waitFor(() => expect(Notification.warning.mock.calls.length + requests.length).toBeGreaterThan(0));

        expect(requests).toEqual([]);
        expect(Notification.warning).toHaveBeenCalledWith(
            'No alternative text set',
            'The Cowriter can set the text only for images inserted with the image plugin of the editor. The content was not changed.',
            8,
        );
        expect(Notification.warning).toHaveBeenCalledTimes(1);
        expect(editor.getData()).toBe(before);
    });

    it('changes nothing when the server refuses the file', async () => {
        status = 403;
        answer = { success: false, error: 'The image file cannot be read.' };
        const { editor } = await editorWithSelectedImage(BLOCK);
        const before = editor.getData();

        clickTheButton(editor);
        await vi.waitFor(() => expect(Notification.error).toHaveBeenCalled());

        expect(Notification.error).toHaveBeenCalledWith('Alt text generation failed', 'The image file cannot be read.', 0, []);
        expect(editor.getData()).toBe(before);
    });
});
