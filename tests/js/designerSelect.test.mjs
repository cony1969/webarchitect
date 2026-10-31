import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import {readFileSync} from 'node:fs';
function helper(){let opened=0,text='',focused=false;
    const search={val(value){text=value;return this;},trigger(name){if(name==='focus')focused=true;return this;}};
    const instance={isOpen:()=>false,dropdown:{$search:search},selection:{}};
    const widget={data:()=>instance,select2:()=>{opened++;}};
    const element={tagName:'SELECT',matches:()=>false};const target={matches:()=>false,closest:()=>({previousElementSibling:element})};
    const context={window:{jQuery:()=>widget},document:{addEventListener(){}}};vm.runInNewContext(readFileSync(new URL('../../public/js/designer-select.js',import.meta.url),'utf8'),context);
    return{context,target,element,get opened(){return opened;},get text(){return text;},get focused(){return focused;}};
}
test('Select2 typing opens search with the first character including Slovak diacritics',()=>{
    for(const key of ['a','Ž','č']){const h=helper();let prevented=false;h.context.window.waSelect2TypeSearch({target:h.target,key,preventDefault(){prevented=true;},stopPropagation(){}});assert.equal(h.opened,1);assert.equal(h.text,key);assert.equal(h.focused,true);assert.equal(prevented,true);}
});
test('Select2 preserves shortcuts navigation composing text existing editors and disabled controls',()=>{
    for(const extra of [{ctrlKey:true,key:'a'},{metaKey:true,key:'a'},{altKey:true,key:'a'},{key:'Tab'},{key:'ArrowDown'},{key:'Enter'},{key:'Escape'},{key:' '},{key:'č',isComposing:true}]){const h=helper();h.context.window.waSelect2TypeSearch({target:h.target,...extra});assert.equal(h.opened,0);}
    const h=helper();h.element.matches=()=>true;h.context.window.waSelect2TypeSearch({target:h.target,key:'a'});assert.equal(h.opened,0);
});
