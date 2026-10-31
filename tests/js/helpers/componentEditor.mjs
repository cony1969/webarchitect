import vm from 'node:vm';
import {readFileSync} from 'node:fs';
import {webcrypto} from 'node:crypto';
const sourceFile = name => readFileSync(new URL('../../../public/js/' + name + '.js', import.meta.url), 'utf8');
export function editor(extra = false) {
    const stores = {}, data = {}, listeners = {};
    let init;
    const context = {crypto: webcrypto, CustomEvent: class {constructor(type, options) {this.type = type; this.detail = options?.detail;}},
        document: {addEventListener(name, callback) {if (name === 'alpine:init') init = callback;}},
        window: {addEventListener(name, callback) {listeners[name] = callback;}, dispatchEvent() {}},
        Alpine: {store(name, value) {if (value) stores[name] = value; return stores[name];}, data(name, value) {data[name] = value;}}};
    vm.runInNewContext(sourceFile('component-controls'), context);
    if(extra){context.window.waCssPseudos=[{value:':hover'},{value:':focus'}];vm.runInNewContext(sourceFile('pseudo-styles'),context);}
    if(extra) for(const script of ['component-bulk','component-menu']) vm.runInNewContext(sourceFile(script),context);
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
