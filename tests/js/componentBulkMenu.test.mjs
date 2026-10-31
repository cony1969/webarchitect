import test from 'node:test';
import assert from 'node:assert/strict';
import {editor} from './helpers/componentEditor.mjs';
const plain=value=>JSON.parse(JSON.stringify(value));
function setup(source){const t=editor(true);t.draft.code=JSON.stringify(source);t.store.updateDocument('component');t.draft.baseline=t.store.snapshot(t.draft);return t;}
function select(t,id,additive=false){return t.store.previewSelected('component',{type:'wa-component-select',token:t.draft.previewToken,nodeId:id,additive});}
test('bulk CSS edits only the changed common property while preserving mixed and individual settings',()=>{
    const t=setup({objects:[{type:'p',style:'color: red; padding: 10px; margin: 2px;',content:'Prvý'},{type:'button',style:'color: blue; padding: 10px; border: 1px solid red;',content:'Druhý'}]});
    const ids=t.controls.elements(JSON.parse(t.draft.code)).map(n=>n.editor_id);select(t,ids[0]);select(t,ids[1],true);
    assert.equal(t.store.dirty('component'),false);assert.equal(t.draft.controls.selectedCount,2);
    assert.equal(t.draft.controls.styleRows.find(r=>r.name==='color').mixed,true);
    assert.equal(t.draft.controls.styleRows.some(r=>r.name==='margin'),false);
    t.draft.controls.styleRows.find(r=>r.name==='padding').value='20px';t.store.stylesChanged('component');
    let nodes=t.controls.elements(JSON.parse(t.draft.code));
    assert.match(nodes[0].style,/color: red/);assert.match(nodes[1].style,/color: blue/);
    assert.match(nodes[0].style,/margin: 2px/);assert.match(nodes[1].style,/border: 1px solid red/);
    assert.ok(nodes.every(n=>n.style.includes('padding: 20px')));
    t.draft.controls.styleRows.find(r=>r.name==='color').value='green';t.store.stylesChanged('component');
    nodes=t.controls.elements(JSON.parse(t.draft.code));assert.ok(nodes.every(n=>n.style.includes('color: green')));
});
test('bulk Bootstrap changes replace the selected family per node and preserve unrelated classes',()=>{
    const t=setup({objects:[{type:'p',class:'p-1 own-first'},{type:'button',class:'p-2 btn own-second'}]});
    const nodes=t.controls.elements(JSON.parse(t.draft.code));select(t,nodes[0].editor_id);select(t,nodes[1].editor_id,true);
    t.store.bootstrapChanged('component',{id:'padding',options:{'':['p-1','p-2','p-3']}},'p-3');
    const result=t.controls.elements(JSON.parse(t.draft.code));assert.equal(result[0].class,'own-first p-3');assert.equal(result[1].class,'btn own-second p-3');
    select(t,result[1].editor_id,true);assert.equal(t.draft.controls.selectedCount,1);
    select(t,result[0].editor_id,true);assert.equal(t.draft.controls.selectedCount,0);assert.equal(t.draft.controls.editable,false);
});
test('heterogeneous selections hide unsupported attributes and update only common ones',()=>{
    const t=setup({objects:[{type:'input',placeholder:'Prvé',name:'field',title:'a'},{type:'p',title:'b',content:'Text'}]});
    const nodes=t.controls.elements(JSON.parse(t.draft.code));select(t,nodes[0].editor_id);select(t,nodes[1].editor_id,true);
    assert.equal(t.draft.controls.commonAttributes.placeholder,false);assert.equal(t.draft.controls.commonAttributes.name,false);assert.equal(t.draft.controls.element.textEditable,false);
    t.draft.controls.element.title='Spoločný';t.store.elementChanged('component');
    const result=t.controls.elements(JSON.parse(t.draft.code));assert.equal(result[0].placeholder,'Prvé');assert.equal(result[0].name,'field');assert.ok(result.every(n=>n.title==='Spoločný'));assert.equal(result[1].content,'Text');
});
test('menu modal reorders stable items adds new identities and preserves styles outside the list',()=>{
    const t=setup({objects:{type:'nav',content:[{type:'a',class:'brand',content:'Môj web'},{type:'ul',class:'navbar-nav',content:[{type:'li',class:'nav-item',content:{type:'a',href:'#a',class:'nav-link',style:'color: red;',content:'A'}},{type:'li',content:{type:'a',href:'#b',class:'nav-link',content:'B'}}]}]}});
    const before=JSON.parse(t.draft.code),a=t.controls.elements(before).find(n=>n.type==='a'&&n.content==='A').editor_id;
    t.store.openMenu('component');assert.equal(t.draft.menu.items.length,2);
    t.store.moveMenuItem('component',0,1);t.store.addMenuItem('component');Object.assign(t.draft.menu.items[2],{label:'Kontakt',href:'#kontakt'});t.store.applyMenu('component');
    const result=JSON.parse(t.draft.code),links=t.controls.elements(result).filter(n=>n.type==='a');
    assert.equal(links[0].content,'Môj web');assert.equal(links[1].content,'B');assert.equal(links[2].editor_id,a);assert.equal(links[2].style,'color: red;');assert.equal(links[3].href,'#kontakt');assert.notEqual(links[3].editor_id,a);
    assert.equal(new Set(t.controls.elements(result).map(n=>n.editor_id)).size,t.controls.elements(result).length);
});
test('menu changes are isolated until applied and reject unsafe links and stale drafts',()=>{
    const t=setup({objects:{type:'nav',class:'nav',content:[{type:'a',href:'#',content:'A'}]}});const before=t.draft.code;
    t.store.openMenu('component');t.draft.menu.items[0].href='javascript:alert(1)';t.store.applyMenu('component');assert.equal(t.draft.code,before);assert.ok(t.draft.menu.error);
    t.draft.menu.items[0].href='#ok';t.draft.code+=' ';t.store.applyMenu('component');assert.ok(t.draft.menu.error);assert.equal(t.draft.code,before+' ');
});

test('bulk pseudo edits preserve normal styles and unrelated per-element pseudo rules',()=>{
    const t=setup({objects:[{type:'a',style:'color:red;',style_rules:[{name:'color',value:'blue',pseudos:[':hover']},{name:'opacity',value:'.5',pseudos:[':focus']}]},{type:'button',style:'color:green;',style_rules:[{name:'color',value:'yellow',pseudos:[':hover']}]}]});
    const nodes=t.controls.elements(JSON.parse(t.draft.code));select(t,nodes[0].editor_id);select(t,nodes[1].editor_id,true);
    const hover=t.draft.controls.styleRows.find(row=>row.pseudos.includes(':hover'));assert.equal(hover.mixed,true);hover.value='purple';t.store.stylesChanged('component');
    const result=t.controls.elements(JSON.parse(t.draft.code));assert.match(result[0].style,/color: red/);assert.match(result[1].style,/color: green/);
    assert.equal(result[0].style_rules.find(row=>row.name==='opacity').value,'.5');assert.ok(result.every(node=>node.style_rules.find(row=>row.name==='color').value==='purple'));
});
