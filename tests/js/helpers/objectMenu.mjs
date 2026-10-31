import vm from 'node:vm';
import assert from 'node:assert/strict';

// Exercise the actual iframe click bridge and the parent form's message handler.
export function objectMenu({store, context, factories, listeners, key, pageId}) {
    const frame = {}, posts = [], handlers = {};
    const form = pageId ? factories.waPageForm(key, pageId) : factories.waLayoutForm(key, {});
    Object.assign(form, {
        $store: pageId ? {pagePreview: store} : {layoutEditor: store},
        $refs: {preview: {contentWindow: frame}}, $watch() {},
    });
    form.init();
    const parent = {postMessage(message) {
        const data = structuredClone(message);
        posts.push(data);
        listeners.get('message')({source: frame, origin: 'null', data});
    }};
    vm.runInNewContext(context.window.waLayoutPreviewScript, {
        parent,
        document: {
            body: {dataset: {waPreviewToken: store.current.previewToken}},
            querySelectorAll: () => [], addEventListener: (type, fn) => handlers[type] = fn,
        },
        window: {addEventListener: (type, fn) => handlers[type] = fn},
    });
    return {
        posts, form, frame,
        click(action, nodeId) {
            let prevented = false, stopped = false;
            const button = {dataset: {waLayoutAction: action, waSelectNode: nodeId}};
            // The event may originate in an icon inside the button.
            handlers.click({
                target: {closest: selector => selector === 'button[data-wa-select-node]' ? button : null},
                preventDefault() {prevented = true;}, stopPropagation() {stopped = true;},
            });
            assert.equal(prevented, true);
            assert.equal(stopped, true);
            assert.equal(posts.at(-1).type, 'wa-layout-action');
            assert.equal(posts.at(-1).action, action);
        },
    };
}
