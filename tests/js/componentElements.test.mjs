import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import {readFileSync} from 'node:fs';
import {webcrypto} from 'node:crypto';
const sourceFile = name => readFileSync(new URL('../../public/js/' + name + '.js', import.meta.url), 'utf8');
const plain = value => JSON.parse(JSON.stringify(value));
function editor() {
    const stores = {}, data = {}, listeners = {};
    let init;
    const context = {crypto: webcrypto, CustomEvent: class {constructor(type, options) {this.type = type; this.detail = options?.detail;}},
        document: {addEventListener(name, callback) {if (name === 'alpine:init') init = callback;}},
        window: {addEventListener(name, callback) {listeners[name] = callback;}, dispatchEvent() {}},
        Alpine: {store(name, value) {if (value) stores[name] = value; return stores[name];}, data(name, value) {data[name] = value;}}};
    vm.runInNewContext(sourceFile('component-controls'), context);
    vm.runInNewContext(sourceFile('component-editor'), context);
    context.window.waComponentPreview = (source, options) => JSON.stringify({source, options});
    init();
    const store = stores.componentEditor;
    store.activeKey = 'component';
    const draft = store.ensure('component');
    draft.loaded = true;
    draft.code = JSON.stringify({objects: {type: 'div', class: 'card', content: [{type: 'h2', content: 'Nadpis'}, {type: 'button', class: 'btn', content: 'Pridať'}]}});
    store.updateDocument('component');
    draft.baseline = store.snapshot(draft);
    return {store, draft, controls: context.window.waComponentControls, context, data};
}
test('selects a descendant without dirtying the component and edits only that element', () => {
    const {store, draft, controls} = editor();
    const before = draft.code;
    const id = controls.elements(JSON.parse(draft.code))[2].editor_id;
    assert.equal(store.previewSelected('component', {type:'wa-component-select', token: draft.previewToken, nodeId: id}), true);
    assert.equal(draft.controls.selectedId, id);
    assert.equal(draft.code, before);
    assert.equal(store.dirty('component'), false);
    store.classesChanged('component', ['btn', 'btn-danger']);
    draft.controls.element.text = 'Odstrániť';
    store.elementChanged('component');
    draft.controls.styleRows = [{name:'padding', value:'12px', pseudos:[]}];
    store.stylesChanged('component');
    const nodes = controls.elements(JSON.parse(draft.code));
    assert.equal(nodes[0].class, 'card'); assert.equal(nodes[1].content, 'Nadpis');
    assert.equal(nodes[2].class, 'btn btn-danger'); assert.equal(nodes[2].content, 'Odstrániť');
    assert.equal(nodes[2].style, 'padding: 12px;'); assert.equal(nodes[2].editor_id, id);
    assert.equal(store.dirty('component'), true);
});
test('rejects other preview tokens unknown elements and inactive editors', () => {
    const {store, draft} = editor();
    const before = draft.code;
    for (const message of [{type:'wa-component-select', token:'other', nodeId:'x'}, {type:'wa-component-select', token:draft.previewToken, nodeId:'unknown'}]) assert.equal(store.previewSelected('component', message), false);
    store.activeKey = 'another';
    assert.equal(store.previewSelected('component', {type:'wa-component-select', token:draft.previewToken, nodeId:draft.controls.selectedId}), false);
    assert.equal(draft.code, before);
});
test('retains selection by identity after a JSON reorder and creates identities only for new nodes', () => {
    const {store, draft, controls} = editor();
    const source = JSON.parse(draft.code), button = source.objects.content[1], id = button.editor_id;
    store.previewSelected('component', {type:'wa-component-select', token:draft.previewToken, nodeId:id});
    source.objects.content = [button, {type:'p', content:'Nový'}, source.objects.content[0]];
    draft.code = JSON.stringify(source);
    store.updateDocument('component');
    assert.equal(draft.controls.selectedId, id); assert.equal(draft.controls.rootIndex, 1);
    const ids = controls.elements(JSON.parse(draft.code)).map(node => node.editor_id);
    assert.equal(new Set(ids).size, 4);
    const stable = draft.code; store.updateDocument('component'); assert.equal(draft.code, stable);
});
test('the parent accepts messages only from its own sandbox iframe', () => {
    const {store, draft, data} = editor();
    const events = {}, ownFrame = {};
    const form = data.waComponentForm('component');
    Object.assign(form, {$refs:{preview:{contentWindow:ownFrame}}, $watch(){}, $nextTick(){}});
    // Capture the handler directly; it verifies both the window and opaque origin.
    form.init();
    const id = JSON.parse(draft.code).objects.content[1].editor_id;
    const message = {type:'wa-component-select', token:draft.previewToken, nodeId:id};
    form.messageHandler({source:{}, origin:'null', data:message});
    assert.notEqual(draft.controls.selectedId, id);
    form.messageHandler({source:ownFrame, origin:'https://foreign.example', data:message});
    assert.notEqual(draft.controls.selectedId, id);
    form.messageHandler({source:ownFrame, origin:'null', data:message});
    assert.equal(draft.controls.selectedId, id);
});
test('sandbox selection blocks form actions and ignores messages from other windows', () => {
    const callbacks = {}, messages = [], nodes = ['root','button'].map(id => ({dataset:{waComponentNode:id}, selected:false, toggleAttribute(name, value){if(name === 'data-wa-component-selected') this.selected = value;}, removeAttribute(){}}));
    const parent = {postMessage(message){messages.push(message);}};
    const context = {window:{}, parent, document:{body:{dataset:{waPreviewToken:'secret',waSelectedNode:'root'}}, querySelectorAll(){return nodes;}, addEventListener(name, fn){callbacks[name] = fn;}}};
    context.window.addEventListener = (name, fn) => {callbacks['window:' + name] = fn;};
    vm.runInNewContext(sourceFile('component-selection'), context);
    vm.runInNewContext(context.window.waComponentPreviewScript, context);
    let cancelled = false;
    callbacks.pointerdown({target:{closest(){return nodes[1];}},preventDefault(){cancelled=true;},stopPropagation(){}});
    assert.equal(cancelled, true); assert.equal(nodes[1].selected, true); assert.equal(messages[0].nodeId, 'button');
    callbacks['window:message']({source:{}, data:{type:'wa-component-selection',token:'secret',nodeId:'root'}});
    assert.equal(nodes[1].selected, true);
    callbacks['window:message']({source:parent, data:{type:'wa-component-selection',token:'secret',nodeId:'root'}});
    assert.equal(nodes[0].selected, true);
    for (const action of ['submit','click','keydown','beforeinput']) {
        cancelled = false; callbacks[action]({preventDefault(){cancelled=true;},stopPropagation(){}}); assert.equal(cancelled, true);
    }
});
