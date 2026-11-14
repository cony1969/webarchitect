import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';
import {randomUUID} from 'node:crypto';
import {objectMenu} from './helpers/objectMenu.mjs';
const plain = value => JSON.parse(JSON.stringify(value));
function editor() {
    let store;
    const events = [], requests = [], factories = {}, listeners = new Map();
    const context = {window: {waProjectEditorConfig: {csrf:'token'}, waComponentPreview: source => JSON.stringify(source), dispatchEvent:event => events.push(event), addEventListener:(type, handler)=>listeners.set(type,handler), removeEventListener:(type,handler)=>{if(listeners.get(type)===handler)listeners.delete(type);}},
        document: {addEventListener: (name, handler) => handler()}, Alpine:{store:(name, value) => value ? store = value : store, data:(name, factory)=>factories[name]=factory},
        CustomEvent:class {constructor(type, options) {this.type=type;Object.assign(this,options);}}, crypto:{randomUUID}, setTimeout:()=>1, clearTimeout(){},
        fetch: async (url, options) => {requests.push({url,...options}); return {ok:true,json: async()=>({data: {preview:{objects:{type:'div'},css:'',js:''}}})};}};
    vm.runInNewContext(readFileSync(new URL('../../public/js/layout-editor.js',import.meta.url),'utf8'), context);
    store.catalogLoaded = true;
    store.catalog = {layouts:[], components:[{id:'container',name:'Kontajner',content_target:'root'}]};
    return {store,context,events,requests,factories,listeners};
}
test('keeps nested content and width per instance and restores the complete saved layout', async () => {
    const {store,context,requests,events} = editor();
    await store.activate({id:'layout',mode:'layout',layoutNew:true,title:'Môj layout'});
    store.addContainer('layout');
    const parent = store.selected('layout');
    store.toggleWidth('layout'); store.addContainer('layout',true); store.addText('layout'); store.setText('layout','Obsah vnútri');
    assert.equal(parent.attributes.full_width,true);
    assert.equal(parent.children[0].attributes.full_width,false);
    assert.equal(parent.children[0].children[0].children[0],'Obsah vnútri');
    assert.equal(store.rows('layout').length,3);
    assert.equal(store.dirty('layout'),true);
    const graph = plain(store.current.form.document);
    context.fetch = async (url,options) => {
        requests.push({url,...options});
        const payload=JSON.parse(options.body);
        assert.deepEqual(payload.document, graph);
        return {ok:true,json:async()=>({data:{...payload,id:'saved',revision:1,shared:false,preview:{objects:[]}},catalog:store.catalog})};
    };
    await store.save('layout');
    assert.equal(store.dirty('layout'),false);
    assert.deepEqual(plain(store.current.form.document),graph);
    assert.equal(events.at(-2).type,'layout-document-saved');
    assert.equal(store.catalog.components.length,1);
    store.discard('layout');
    store.apply('reopen',{id:'saved',name:'Môj layout',revision:1,shared:false,document:graph,preview:{objects:[]}});
    assert.deepEqual(plain(store.drafts.reopen.form.document),graph);
    assert.equal(store.dirty('reopen'),false);
});
test('failed saves retain unsaved contents and never announce a successful save',async()=>{
    const {store,context,events}=editor();
    await store.activate({id:'layout',mode:'layout',layoutNew:true,title:'Layout'});
    store.addContainer('layout');
    const graph=plain(store.current.form.document);
    context.fetch=async()=>({ok:false,json:async()=>({message:'Layout medzitým zmenil iný editor.'})});
    await store.save('layout');
    assert.equal(store.dirty('layout'),true);
    assert.deepEqual(plain(store.current.form.document),graph);
    assert.match(store.current.error,/iný editor/);
    assert.equal(store.current.saving,false);
    assert.equal(events.some(e=>e.type==='layout-document-saved'),false);
});
test('an outdated preview response cannot replace a newer preview or a closed draft',async()=>{
    const {store,context}=editor();
    await store.activate({id:'layout',mode:'layout',layoutNew:true,title:'Layout'});
    const pending=[];
    context.fetch=()=>new Promise(resolve=>pending.push(resolve));
    store.current.sequence=1; const first=store.preview('layout',1);
    store.current.sequence=2; const second=store.preview('layout',2);
    const response=label=>({ok:true,json:async()=>({data:{preview:{objects:label}}})});
    pending[1](response('new')); await second;
    pending[0](response('old')); await first;
    assert.equal(store.current.preview,JSON.stringify({objects:'new'}));
    store.current.sequence=3; const third=store.preview('layout',3); store.discard('layout');
    pending[2](response('closed')); await third;
    assert.equal(store.drafts.layout,undefined);
});

test('preview captions select the exact instance without modifying the layout and reject other frames',async()=>{
    const {store,factories,listeners}=editor();
    await store.activate({id:'layout',mode:'layout',layoutNew:true,title:'Layout'});
    store.addContainer('layout'); const outer=store.selected('layout');
    store.addContainer('layout',true); const inner=store.selected('layout');
    const before=JSON.stringify(store.current.form), preview=store.current.preview, baseline=store.current.baseline;
    const posts=[], frame={postMessage:(...args)=>posts.push(args)}, watchers=[];
    const form=factories.waLayoutForm('layout',{});
    Object.assign(form,{$store:{layoutEditor:store},$refs:{preview:{contentWindow:frame}},$watch:(name,callback)=>watchers.push(callback)});
    form.init();
    const event=(nodeId,source=frame,token=store.drafts.layout.previewToken)=>({source,origin:'null',data:{type:'wa-layout-select',token,nodeId}});
    const handler=listeners.get('message');
    handler(event(outer.id,{})); assert.equal(store.current.selectedId,inner.id);
    handler(event(outer.id,frame,'wrong')); assert.equal(store.current.selectedId,inner.id);
    handler(event(outer.id)); assert.equal(store.current.selectedId,outer.id);
    handler(event('missing')); assert.equal(store.current.selectedId,outer.id);
    handler(event(inner.id)); assert.equal(store.current.selectedId,inner.id);
    assert.equal(JSON.stringify(store.current.form),before); assert.equal(store.current.preview,preview); assert.equal(store.current.baseline,baseline);
    watchers[0](); assert.equal(posts.at(-1)[0].nodeId,inner.id);
    store.activeKey=null; handler(event(outer.id)); assert.equal(store.drafts.layout.selectedId,inner.id);
    form.destroy(); assert.equal(listeners.has('message'),false);
});
test('sandbox bridge synchronizes outline and caption state and only accepts the parent channel',()=>{
    const {context}=editor(), handlers={}, posts=[];
    const caption={tagName:'BUTTON',classList:{contains:name=>name==='wa-preview-caption'},dataset:{waSelectNode:'inner'},setAttribute(name,value){this[name]=value;}};
    const container=id=>({dataset:{waLayoutNode:id},children:id==='inner'?[caption]:[],classList:{toggle(name,value){this[name]=value;}}});
    const outer=container('outer'), inner=container('inner'), parent={postMessage:(...args)=>posts.push(args)};
    outer.contains = object => object === inner;
    caption.style = {
        removeProperty(name) { delete this[name]; },
        setProperty(name,value) { this[name] = value; },
    };
    caption.parentElement = {getBoundingClientRect: () => ({top:0,bottom:20,left:225,right:235})};
    caption.getBoundingClientRect = () => ({top: caption.style.transform === 'none' ? 0 : -10,left:237,width:132,height:26});
    const swatchColors = {};
    caption.querySelector = selector => ({style: {setProperty(name, value) { swatchColors[selector] = value; }}});
    const bridgeContext={parent, document:{documentElement:{clientWidth:300,clientHeight:200},body:{dataset:{waPreviewToken:'channel',waSelectedNode:'outer'}},querySelectorAll:()=>[outer,inner],addEventListener:(type,handler)=>handlers[type]=handler},window:{addEventListener:(type,handler)=>handlers[type]=handler}};
    bridgeContext.getComputedStyle = () => ({color:'rgb(10, 20, 30)',backgroundColor:'rgba(0, 0, 0, 0)'});
    vm.runInNewContext(context.window.waLayoutPreviewScript,bridgeContext);
    assert.equal(outer.classList['wa-preview-selected'],true); assert.equal(caption['aria-pressed'],'false');
    handlers.click({target:{closest:()=>caption},preventDefault(){},stopPropagation(){}});
    assert.deepEqual(plain(posts[0][0]),{type:'wa-layout-select',token:'channel',nodeId:'inner'});
    const message={type:'wa-layout-selection',token:'channel',nodeId:'inner'};
    handlers.message({source:{},data:message}); assert.equal(outer.classList['wa-preview-selected'],true);
    handlers.message({source:parent,data:message}); assert.equal(inner.classList['wa-preview-selected'],true); assert.equal(outer.classList['wa-preview-selected'],false); assert.equal(caption['aria-pressed'],'true');
    assert.equal(inner.classList['wa-preview-primary'],true); assert.equal(outer.classList['wa-preview-primary-ancestor'],true); assert.equal(caption.style.transform,'none');
    assert.equal(caption.style['--wa-caption-left'],'-61px');
    assert.equal(caption.style['--wa-caption-top'],'4px');
    assert.equal(swatchColors['[data-wa-layout-action=text-color] .wa-preview-color-swatch'],'rgb(10, 20, 30)');
    assert.equal(swatchColors['[data-wa-layout-action=background-color] .wa-preview-color-swatch'],'rgba(0, 0, 0, 0)');
    handlers.resize(); assert.equal(inner.classList['wa-preview-primary'],true);
});

test('full height toggles only the selected instance and returns an older layout to a clean state',async()=>{
    const {store}=editor();
    await store.activate({id:'layout',mode:'layout',layoutNew:true,title:'Layout'});
    store.addContainer('layout'); const parent=store.selected('layout');
    store.addContainer('layout',true); const child=store.selected('layout');
    const before=JSON.stringify(store.current.form);
    store.current.baseline=before;
    store.toggleHeight('layout');
    assert.equal(child.attributes.full_height,true); assert.equal(parent.attributes.full_height,undefined);
    assert.equal(store.dirty('layout'),true);
    store.toggleHeight('layout');
    assert.equal(JSON.stringify(store.current.form),before); assert.equal(store.dirty('layout'),false);
    store.current.saving=true; store.toggleHeight('layout');
    assert.equal(child.attributes.full_height,undefined);
});

test('new non-container components cannot become the default source for Add Container and open in their own editor',async()=>{
    const {store,events}=editor();
    store.catalog.components.unshift({id:'navbar',name:'Horná lišta',is_container:false,content_target:'root',item_path:'bootstrap/navbar.json'});
    await store.activate({id:'layout',mode:'layout',layoutNew:true,title:'Layout'});
    store.current.componentId='navbar';store.addContainer('layout');
    assert.equal(store.selected('layout').attributes.component_id,'container');
    const node={id:'navigation',type:'cms-component',attributes:{component_id:'navbar',content_target:'root'},children:[]};
    store.current.form.document.nodes.push(node);store.select('layout','navigation');store.openComponent('layout');
    assert.equal(store.rows('layout').at(-1).label,'Horná lišta');
    assert.deepEqual(plain(events.at(-1).detail),{title:'Horná lišta',mode:'component',componentId:'navbar',componentPath:'bootstrap/navbar.json'});
});

test('older combined-layout cards reopen the populated personal layout after its name is corrected',async()=>{
    const {store}=editor();
    store.catalog.layouts=[{id:'personal-combined',name:'topbar + sidebar'}];
    const loaded=[];store.load=async key=>loaded.push(store.drafts[key].id);
    await store.activate({id:'old-card',mode:'layout',title:'tobbar + sidebar',layoutId:'shared-empty'});
    assert.deepEqual(loaded,['personal-combined']);
    assert.equal(store.current.id,'personal-combined');
});

test('object actions edit the exact source and duplicate uses without cloning definitions', async () => {
    const {store,events} = editor();
    await store.activate({id:'layout',mode:'layout',layoutNew:true,title:'Layout'});
    store.addContainer('layout'); const parent = store.selected('layout');
    store.addContainer('layout', true); const child = store.selected('layout');
    store.current.baseline = JSON.stringify(store.current.form);
    const action = (name, id = parent.id) => store.previewAction('layout', {type:'wa-layout-action',token:store.current.previewToken,nodeId:id,action:name});
    assert.equal(action('edit'), true);
    assert.equal(events.at(-1).type, 'add-new-tab');
    assert.equal(events.at(-1).detail.componentId, 'container');
    assert.equal(store.dirty('layout'), false);
    assert.equal(action('duplicate'), true);
    const nodes = store.current.form.document.nodes;
    assert.equal(nodes.length, 2);
    assert.notEqual(nodes[0].id, nodes[1].id);
    assert.notEqual(nodes[0].children[0].id, nodes[1].children[0].id);
    assert.equal(nodes[1].attributes.component_id, parent.attributes.component_id);
    assert.equal(nodes[1].children[0].attributes.component_id, child.attributes.component_id);
    assert.equal(store.current.selectedId, nodes[1].id);
    assert.equal(store.catalog.components.length, 1);
    const original = plain(nodes[0]);
    action('remove', nodes[1].id);
    assert.equal(nodes.length, 1);
    assert.deepEqual(plain(nodes[0]), original);
    assert.equal(store.catalog.components.length, 1);
});
test('moves an instance between regions and sibling positions while preserving its subtree and identity', async () => {
    const {store} = editor();
    await store.activate({id:'layout',mode:'layout',layoutNew:true,title:'Layout'});
    store.addContainer('layout'); const first = store.selected('layout');
    store.addContainer('layout', true); const child = store.selected('layout');
    store.addText('layout');
    const childBefore = plain(child);
    store.addContainer('layout'); const second = store.selected('layout');
    store.select('layout', child.id); store.beginMove('layout');
    store.current.move.targetId = second.id;
    store.current.move.beforeId = '';
    store.applyMove('layout');
    assert.equal(store.find(store.current, first.id).children.length, 0);
    assert.deepEqual(plain(store.find(store.current, second.id).children[0]), childBefore);
    assert.equal(store.current.selectedId, child.id);
    store.beginMove('layout'); store.current.move.targetId = ''; store.current.move.beforeId = first.id; store.applyMove('layout');
    assert.deepEqual(plain(store.current.form.document.nodes.map(node => node.id)), [child.id, first.id, second.id]);
    assert.deepEqual(plain(store.current.form.document.nodes[0]), childBefore);
    assert.equal(store.current.move, null);
});
test('rejects descendant destinations stale positions foreign actions and edits during saving', async () => {
    const {store} = editor();
    await store.activate({id:'layout',mode:'layout',layoutNew:true,title:'Layout'});
    store.addContainer('layout'); const parent = store.selected('layout');
    store.addContainer('layout', true); const child = store.selected('layout');
    store.select('layout', parent.id); store.beginMove('layout');
    const before = JSON.stringify(store.current.form);
    assert.equal(store.moveTargets('layout').some(target => [parent.id, child.id].includes(target.id)), false);
    store.current.move.targetId = child.id; store.applyMove('layout');
    assert.equal(JSON.stringify(store.current.form), before);
    assert.ok(store.current.move.error);
    store.current.move.targetId = ''; store.current.move.beforeId = 'missing'; store.applyMove('layout');
    assert.equal(JSON.stringify(store.current.form), before);
    const message = {type:'wa-layout-action',token:store.current.previewToken,nodeId:parent.id,action:'remove'};
    assert.equal(store.previewAction('layout', {...message,token:'foreign'}), false);
    assert.equal(store.previewAction('layout', {...message,action:'unknown'}), false);
    store.current.saving = true;
    assert.equal(store.previewAction('layout', message), false);
    store.applyMove('layout'); store.duplicate('layout');
    assert.equal(JSON.stringify(store.current.form), before);
});
test('routes sandbox object actions only from the matching preview window', async () => {
    const {store,factories,listeners} = editor();
    await store.activate({id:'layout',mode:'layout',layoutNew:true,title:'Layout'});
    store.addContainer('layout'); const id = store.current.selectedId;
    const frame = {}, form = factories.waLayoutForm('layout', {});
    Object.assign(form, {$store:{layoutEditor:store}, $refs:{preview:{contentWindow:frame}}, $watch(){}});
    form.init();
    const data = {type:'wa-layout-action',token:store.current.previewToken,nodeId:id,action:'duplicate'};
    listeners.get('message')({source:{},origin:'null',data});
    assert.equal(store.current.form.document.nodes.length, 1);
    listeners.get('message')({source:frame,origin:'https://foreign.example',data});
    assert.equal(store.current.form.document.nodes.length, 1);
    listeners.get('message')({source:frame,origin:'null',data});
    assert.equal(store.current.form.document.nodes.length, 2);
});

test('preview menu sits next to the object name with labeled buttons and only trusted preview code', () => {
    const escape = value => String(value).replaceAll('&','&amp;').replaceAll('"','&quot;').replaceAll('<','&lt;').replaceAll('>','&gt;');
    class Element {
        constructor(tag) {this.tag=tag;this.tagName=tag.toUpperCase();this.attributes={};this.nodes=[];this.textContent='';this.className='';this.classList={add:(...classes)=>{this.className += ' ' + classes.join(' ');},contains:name=>this.className.split(/\s+/).includes(name)};}
        setAttribute(name,value){if(name==='class')this.className=String(value);else this.attributes[name]=String(value);}
        getAttribute(name){return name==='class'?this.className:this.attributes[name]??null;}
        append(node){this.nodes.push(node);}
        get children(){return this.nodes.filter(node=>node instanceof Element);}
        get outerHTML(){const attributes={...this.attributes,...(this.className?{class:this.className.trim()}: {})};return '<'+this.tag+Object.entries(attributes).map(([key,value])=>' '+key+'="'+escape(value)+'"').join('')+'>'+escape(this.textContent)+this.nodes.map(node=>node.outerHTML).join('')+'</'+this.tag+'>';}
    }
    const context={crypto:{randomUUID},location:{origin:'https://test.example'},document:{addEventListener(){},createElement:tag=>new Element(tag),createTextNode:value=>({outerHTML:escape(value)})},window:{waPseudoStyles:{rules:()=>[]},waLayoutPreviewScript:'trustedBridge();'}};
    vm.runInNewContext(readFileSync(new URL('../../public/js/component-editor.js',import.meta.url),'utf8'),context);
    const html=context.window.waComponentPreview({objects:{type:'div',class:'container','data-wa-layout-node':'instance'},js:'runUserJavascript();'}, {nestedContainers:true,selectionToken:'channel',selectedId:'instance'});
    assert.match(html, /<span class="wa-preview-caption"><button[^>]*class="wa-preview-caption-label"/);
    for(const action of ['edit','move','duplicate','remove']) assert.match(html,new RegExp('data-wa-layout-action="'+action+'"[^>]*title="[^"]+"[^>]*aria-label='));
    assert.match(html,/wa-preview-selected/);
    assert.match(html,/role="group"/);
    assert.match(html,/<script nonce="[^"]+">[^]*wa-preview-pointerdown[^]*trustedBridge\(\);<\/script>/);
    assert.equal(html.includes('runUserJavascript'),false);
});

test('layout selection sends cloneable data when selected IDs are reactive proxies',async()=>{
    const {store,factories}=editor();await store.activate({id:'layout',mode:'layout',layoutNew:true,title:'Layout'});store.addContainer('layout');const id=store.current.selectedId;
    store.current.selectedIds=new Proxy([id],{});let received;
    const form=factories.waLayoutForm('layout',{});Object.assign(form,{$store:{layoutEditor:store},$refs:{preview:{contentWindow:{postMessage(message){received=structuredClone(message);}}}}});
    assert.doesNotThrow(()=>form.syncSelection());assert.deepEqual(received.nodeIds,[id]);assert.equal(received.nodeId,id);
});

test('all four menu buttons reach the layout editor through the iframe bridge', async () => {
    const fixture = editor(), {store, events} = fixture;
    await store.activate({id:'layout', mode:'layout', layoutNew:true, title:'Layout'});
    store.addContainer('layout'); const parent = store.selected('layout');
    store.addContainer('layout', true); const child = store.selected('layout');
    store.addText('layout'); store.setText('layout', 'Zachovaný vnorený obsah');
    store.addContainer('layout'); const target = store.selected('layout');
    store.current.baseline = JSON.stringify(store.current.form);
    const menu = objectMenu({...fixture, key:'layout'});

    menu.click('edit', child.id);
    assert.equal(events.at(-1).type, 'add-new-tab');
    assert.equal(events.at(-1).detail.componentId, child.attributes.component_id);
    assert.equal(store.current.selectedId, child.id);
    assert.equal(store.dirty('layout'), false);

    menu.click('move', child.id);
    assert.equal(store.current.move.nodeId, child.id);
    assert.equal(store.current.move.targetId, parent.id);
    assert.equal(store.dirty('layout'), false);
    store.current.move = null; // Cancel leaves the entire document intact.
    assert.equal(store.dirty('layout'), false);
    menu.click('move', child.id);
    store.current.move.targetId = target.id; store.current.move.beforeId = '';
    store.applyMove('layout');
    assert.deepEqual(plain(store.find(store.current, target.id).children), [plain(child)]);
    assert.equal(store.find(store.current, parent.id).children.length, 0);
    assert.equal(store.current.move, null);

    menu.click('duplicate', child.id);
    const copy = store.selected('layout');
    assert.notEqual(copy.id, child.id);
    assert.notEqual(copy.children[0].id, child.children[0].id);
    assert.deepEqual(plain(copy.attributes), plain(child.attributes));
    assert.equal(copy.children[0].children[0], 'Zachovaný vnorený obsah');
    assert.equal(store.catalog.components.length, 1);
    const copyId = copy.id;
    store.select('layout', parent.id, true);
    menu.click('remove', copyId); // A menu action addresses that object, even after a bulk selection.
    assert.equal(store.find(store.current, copyId), null);
    assert.ok(store.find(store.current, parent.id));
    assert.deepEqual(plain(store.find(store.current, target.id).children), [plain(child)]);
    assert.equal(store.current.selectedId, null);
    assert.equal(store.catalog.components.length, 1);
    menu.form.destroy();
});
