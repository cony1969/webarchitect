import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import {readFileSync} from 'node:fs';
import {randomUUID} from 'node:crypto';
function editor(){
    const stores={},init=[],events=[],requests=[],factories={};
    const context={crypto:{randomUUID},setTimeout:()=>1,clearTimeout(){},CustomEvent:class{constructor(type,options){this.type=type;this.detail=options?.detail;}},
        document:{addEventListener(name,fn){if(name==='alpine:init')init.push(fn);}},
        window:{waProjectEditorConfig:{csrf:'token'},waComponentPreview:(source,options)=>JSON.stringify({source,options}),addEventListener(){},dispatchEvent:e=>events.push(e)},
        Alpine:{store(name,value){if(value)stores[name]=value;return stores[name];},data(name,factory){factories[name]=factory;}},
        fetch:async(url,options={})=>{requests.push({url,options});return {ok:true,json:async()=>({data:{id:'page',name:'Úvod',revision:1,document:{schema_version:1,nodes:[],css:'',js:''},preview:{objects:[]},components:[]},catalog:{layouts:[],components:[]}})};}};
    for(const name of ['layout-editor','page-preview'])vm.runInNewContext(readFileSync(new URL('../../public/js/'+name+'.js',import.meta.url),'utf8'),context);
    for(const fn of init)fn();return{store:stores.pagePreview,context,events,requests,factories};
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

test('page selection crosses the iframe boundary with a cloneable array rather than an Alpine proxy',async()=>{
    const {store,factories}=editor();await store.activate({id:'tab',mode:'page',pageId:'page'});store.addPageText('tab');
    const id=store.current.selectedId;store.current.selectedIds=new Proxy([id],{});
    assert.throws(()=>structuredClone({nodeIds:store.current.selectedIds}),{name:'DataCloneError'});
    let received;
    const form=factories.waPageForm('tab','page');Object.assign(form,{$store:{pagePreview:store},$refs:{preview:{contentWindow:{postMessage(message){received=structuredClone(message);}}}}});
    assert.doesNotThrow(()=>form.syncSelection());assert.deepEqual(received.nodeIds,[id]);assert.equal(received.nodeId,id);
});
