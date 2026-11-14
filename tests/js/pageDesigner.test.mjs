import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import {readFileSync} from 'node:fs';
import {randomUUID} from 'node:crypto';
import {objectMenu} from './helpers/objectMenu.mjs';
function editor(){
    const stores={},init=[],events=[],requests=[],factories={},listeners=new Map();
    const context={crypto:{randomUUID},setTimeout:()=>1,clearTimeout(){},CustomEvent:class{constructor(type,options){this.type=type;this.detail=options?.detail;}},
        document:{addEventListener(name,fn){if(name==='alpine:init')init.push(fn);}},
        window:{waProjectEditorConfig:{csrf:'token'},waComponentPreview:(source,options)=>JSON.stringify({source,options}),addEventListener:(type,fn)=>listeners.set(type,fn),removeEventListener:(type)=>listeners.delete(type),dispatchEvent:e=>events.push(e)},
        Alpine:{store(name,value){if(value)stores[name]=value;return stores[name];},data(name,factory){factories[name]=factory;}},
        fetch:async(url,options={})=>{requests.push({url,options});return {ok:true,json:async()=>({data:{id:'page',name:'Úvod',revision:1,document:{schema_version:1,nodes:[],css:'',js:''},preview:{objects:[]},components:[]},catalog:{layouts:[],components:[]}})};}};
    for(const name of ['layout-editor','page-preview'])vm.runInNewContext(readFileSync(new URL('../../public/js/'+name+'.js',import.meta.url),'utf8'),context);
    for(const fn of init)fn();return{store:stores.pagePreview,context,events,requests,factories,listeners};
}
test('a page reuses designer selection and edits and keeps unsaved changes when tabs switch',async()=>{
    const {store,requests}=editor();await store.activate({id:'tab',mode:'page',pageId:'page'});await store.load('tab');
    store.catalog.components=[{id:'source',name:'Panel',content_target:'root',root_count:1}];store.current.insertId='source';store.insertComponent('tab');
    const panel=store.selected('tab');store.addPageText('tab');store.setText('tab','Nový obsah');assert.equal(panel.children[0].children[0],'Nový obsah');
    assert.equal(store.dirty('tab'),true);const before=JSON.stringify(store.current.form),calls=requests.length;
    await store.activate({id:'other',mode:'layout'});await store.activate({id:'tab',mode:'page',pageId:'page'});
    assert.equal(JSON.stringify(store.current.form),before);assert.ok(requests.length>calls);
});
test('page saves send the editable document and revision to the dedicated page endpoint',async()=>{
    const {store,context,requests}=editor();await store.activate({id:'tab',mode:'page',pageId:'page'});await store.load('tab');store.addPageText('tab');
    const document=JSON.parse(JSON.stringify(store.current.form.document));
    context.fetch=async(url,options)=>{requests.push({url,options});const payload=JSON.parse(options.body);return{ok:true,json:async()=>({data:{id:'page',revision:2,name:payload.name,document:payload.document,preview:{objects:[]}},catalog:store.catalog,project_tree:[]})};};
    await store.save('tab');assert.equal(requests.at(-1).url,'/api/cms/page-designer/page');assert.equal(requests.at(-1).options.method,'PUT');
    assert.deepEqual(JSON.parse(requests.at(-1).options.body).document,document);assert.equal(store.current.revision,2);assert.equal(store.dirty('tab'),false);
});
test('Cmd/Ctrl selection toggles layout instances without changing the page document',async()=>{
    const {store}=editor();await store.activate({id:'tab',mode:'page',pageId:'page'});await store.load('tab');store.addPageText('tab');const a=store.current.selectedId;store.current.selectedId=null;store.current.selectedIds=[];store.addPageText('tab');const b=store.current.selectedId;
    const before=JSON.stringify(store.current.form);store.select('tab',a);store.select('tab',b,true);assert.equal(store.selectedNodes('tab').length,2);assert.equal(JSON.stringify(store.current.form),before);
    store.select('tab',b,true);assert.equal(store.selectedNodes('tab').length,1);store.remove('tab');assert.equal(store.current.form.document.nodes.length,1);assert.equal(store.current.form.document.nodes[0].id,b);
});

test('choosing a library layout on an empty page applies it to the page draft without a confirmation', async () => {
    const {store, context, requests} = editor();
    await store.activate({id:'tab', mode:'page', pageId:'page'});
    const document = {...store.current.form.document, nodes:[{id:'container',type:'div',attributes:{},children:[]}]};
    store.catalog.layouts = [{id:'old-shared-id'}];
    const library = context.Alpine.store('layoutEditor');
    library.catalogLoaded = true;
    library.catalog.layouts = [{id:'starter'}];
    context.fetch = async (url, options) => {
        requests.push({url, options});
        return {ok:true, json:async () => ({data:{layout_id:'starter', document, preview:{objects:[]}}})};
    };
    assert.equal(store.applyLibraryLayout('missing'), false);
    assert.equal(store.applyLibraryLayout('old-shared-id'), false);
    assert.equal(store.applyLibraryLayout('starter'), true);
    assert.equal(store.applyLibraryLayout('starter'), false);
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(requests.at(-1).url, '/api/cms/page-designer/page/layout');
    assert.deepEqual(JSON.parse(requests.at(-1).options.body), {layout_id:'starter'});
    assert.equal(store.current.form.layout_id, 'starter');
    assert.equal(store.current.form.document.nodes[0].id, 'container');
    assert.equal(store.current.layoutOpen, false);
    assert.equal(store.dirty('tab'), true);
});

test('undo restores the previously assigned layout and its contents after replacing it', async () => {
    const {store, context} = editor();
    await store.activate({id:'tab', mode:'page', pageId:'page'});
    const data = {...store.current.data, layout_id:'original-layout'};
    store.apply('tab', data);
    store.addPageText('tab');
    const before = JSON.stringify(store.current.form);
    const revision = store.current.revision;
    store.catalog.layouts = [{id:'different-layout'}];
    assert.equal(store.applyLibraryLayout('different-layout'), true);
    assert.equal(store.current.layoutOpen, true);
    assert.equal(JSON.stringify(store.current.form), before);
    context.fetch = async () => ({ok:true, json:async () => ({data:{
        layout_id:'different-layout', document:data.document, preview:{objects:[]},
    }})});

    await store.chooseLayout('tab');
    assert.equal(store.current.form.layout_id, 'different-layout');
    assert.equal(store.current.form.document.nodes.length, 0);
    store.restoreHistory('tab', 'undo');
    assert.equal(JSON.stringify(store.current.form), before);
    assert.equal(store.current.layoutChoice, 'original-layout');
    assert.equal(store.current.revision, revision);
    store.restoreHistory('tab', 'redo');
    assert.equal(store.current.form.layout_id, 'different-layout');
    store.addPageText('tab');
    assert.equal(store.current.history.future.length, 0);
});

test('inserts a sibling after a text selection and keeps text and selection through reordering', async () => {
    const {store} = editor();
    await store.activate({id:'tab', mode:'page', pageId:'page'});
    store.addPageText('tab');
    const first = store.current.selectedId;
    store.setText('tab', 'Prvý text');
    store.addPageText('tab');
    const second = store.current.selectedId;
    store.setText('tab', 'Druhý text');
    assert.equal(store.current.form.document.nodes[1].id, second);
    store.reorder('tab', second, -1);
    assert.equal(store.current.form.document.nodes[0].id, second);
    assert.equal(store.text('tab'), 'Druhý text');
    store.restoreHistory('tab', 'undo');
    assert.equal(store.current.form.document.nodes[0].id, first);
    assert.equal(store.current.selectedId, second);
});

test('page selection crosses the iframe boundary with a cloneable array rather than an Alpine proxy',async()=>{
    const {store,factories}=editor();await store.activate({id:'tab',mode:'page',pageId:'page'});store.addPageText('tab');
    const id=store.current.selectedId;store.current.selectedIds=new Proxy([id],{});
    assert.throws(()=>structuredClone({nodeIds:store.current.selectedIds}),{name:'DataCloneError'});
    let received;
    const form=factories.waPageForm('tab','page');Object.assign(form,{$store:{pagePreview:store},$refs:{preview:{contentWindow:{postMessage(message){received=structuredClone(message);}}}}});
    assert.doesNotThrow(()=>form.syncSelection());assert.deepEqual(received.nodeIds,[id]);assert.equal(received.nodeId,id);
});

test('all four menu buttons edit project settings and change only the addressed page instances', async () => {
    const fixture=editor(), {store,context,events,requests}=fixture;
    await store.activate({id:'tab',mode:'page',pageId:'page'});
    store.catalog.components=[{id:'source',name:'Panel',content_target:'root',root_count:1}];
    store.current.insertId='source';store.insertComponent('tab');const source=store.selected('tab');
    store.addPageText('tab');store.setText('tab','Vlastný text');
    store.select('tab', source.id);store.current.selectedIds=[];store.current.selectedId=null;
    store.insertComponent('tab');const target=store.selected('tab');
    const menu=objectMenu({...fixture,key:'tab',pageId:'page'});
    context.fetch=async(url,options)=>{
        requests.push({url,options});
        assert.equal(url,'/api/cms/page-designer/page/component');
        assert.deepEqual(JSON.parse(options.body),{component_id:'source',revision:1});
        return {ok:true,json:async()=>({data:{id:'project-settings',name:'Panel projektu',item_path:'cms/project-settings.json'},catalog:{layouts:[],components:[{id:'project-settings',name:'Panel projektu',content_target:'root',root_count:1}]}})};
    };
    menu.click('edit',source.id);
    assert.equal(store.current.saving,true);
    await new Promise(resolve=>setImmediate(resolve));
    assert.equal(store.current.saving,false);
    assert.equal(source.attributes.component_id,'project-settings');
    assert.equal(target.attributes.component_id,'source');
    assert.equal(events.at(-1).type,'add-new-tab');
    assert.equal(events.at(-1).detail.componentId,'project-settings');
    assert.equal(events.at(-1).detail.componentPath,'cms/project-settings.json');

    const before=JSON.stringify(store.current.form);
    menu.click('move',source.id);store.current.move=null;
    assert.equal(JSON.stringify(store.current.form),before);
    menu.click('move',source.id);store.current.move.targetId=target.id;store.current.move.beforeId='';store.applyMove('tab');
    assert.equal(store.current.form.document.nodes.length,1);
    assert.equal(store.current.form.document.nodes[0].children[0].id,source.id);
    menu.click('duplicate',source.id);const copy=store.selected('tab');
    assert.notEqual(copy.id,source.id);assert.notEqual(copy.children[0].id,source.children[0].id);
    assert.equal(copy.attributes.component_id,'project-settings');
    assert.equal(copy.children[0].children[0],'Vlastný text');
    assert.equal(store.catalog.components.length,1);
    const calls=requests.length;
    menu.click('remove',copy.id);
    assert.equal(store.find(store.current,copy.id),null);
    assert.equal(store.find(store.current,source.id).children[0].children[0],'Vlastný text');
    assert.equal(requests.length,calls); // Move/duplicate/remove stay local until Save.
    assert.equal(store.current.selectedId,null);
    menu.form.destroy();
});

test('failed Edit retains the original page object and reports the server error', async () => {
    const fixture=editor(),{store,context,events,listeners}=fixture;
    await store.activate({id:'tab',mode:'page',pageId:'page'});
    store.catalog.components=[{id:'source',name:'Panel',content_target:'root'}];
    store.current.insertId='source';store.insertComponent('tab');const id=store.current.selectedId;
    const before=JSON.stringify(store.current.form),menu=objectMenu({...fixture,key:'tab',pageId:'page'});
    const data={type:'wa-layout-action',token:store.current.previewToken,nodeId:id,action:'remove'};
    for(const event of [{source:{},origin:'null',data},{source:menu.frame,origin:'https://foreign.example',data},{source:menu.frame,origin:'null',data:{...data,token:'wrong'}}])listeners.get('message')(event);
    assert.equal(JSON.stringify(store.current.form),before);
    context.fetch=async()=>({ok:false,json:async()=>({message:'Stránka sa medzitým zmenila.'})});
    menu.click('edit',id);await new Promise(resolve=>setImmediate(resolve));
    assert.equal(JSON.stringify(store.current.form),before);
    assert.equal(store.current.saving,false);assert.match(store.current.error,/medzitým/);
    assert.equal(events.some(event=>event.type==='add-new-tab'),false);
    menu.form.destroy();
});
