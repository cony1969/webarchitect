(() => {
    'use strict';
    const copy = value => JSON.parse(JSON.stringify(value));
    const key = row => row.name.trim()+'|'+(row.pseudos||[]).join(',');
    const comparable = row => JSON.stringify([row.name,row.value,row.pseudos||[]]);
    const attrTypes = {name:['input','button','select','textarea'],placeholder:['input','textarea'],value:['input','button','option'],href:['a']};
    const supports = (type, property) => !attrTypes[property] || attrTypes[property].includes(type);
    const cssApplies = (types, name) => types.every(type => !/^object-(fit|position)$/.test(name)||['img','video','canvas','iframe','object'].includes(type)) && types.every(type=> !/^(table-layout|border-collapse|border-spacing|caption-side)$/.test(name)||['table','caption'].includes(type));
    window.waBulk = {cssApplies,install(store) {
        const c=window.waComponentControls, baseSync=c.sync;
        const targets=(draft,source)=>c.elements(source).filter(node=>(draft.controls.selectedIds?.length?draft.controls.selectedIds:[draft.controls.selectedId]).includes(node.editor_id));
        const rows=node=>[...c.styleRows(String(c.attribute(node,'style'))).map(row=>({...row,pseudos:[]})),...(window.waPseudoStyles?.rules(node)||[]).flatMap(row=>row.pseudos.map(pseudo=>({...row,pseudos:[pseudo]})))];
        const classes=(draft,nodes)=>{const lists=nodes.map(n=>c.tokens(c.attribute(n,'class')));draft.controls.classTokens=lists.length?lists[0].filter(t=>lists.every(list=>list.includes(t))):[];};
        c.sync=(draft,source)=>{
            baseSync(draft,source);const ui=draft.controls, all=c.elements(source);
            if(ui.selectionEmpty){ui.selectedIds=[];ui.selectedId=null;ui.selectedCount=0;ui.editable=false;ui.rootIndex=-1;return;}
            let ids=(ui.selectedIds||[]).filter(id=>all.some(n=>n.editor_id===id));
            if(!ids.includes(ui.selectedId))ids=ui.selectedId?[ui.selectedId]:[];
            ui.selectedIds=ids;ui.selectedCount=ids.length;const nodes=targets(draft,source);ui.selectedTypes=nodes.map(n=>n.type);
            ui.commonAttributes=Object.fromEntries(Object.keys(attrTypes).map(name=>[name,nodes.every(n=>supports(n.type,name))]));
            ui.bulkAllowedFields=ids.length>1?(window.waComponentPropertyConfig?.fields||[]).filter(f=>f.id!=='container'||nodes.every(n=>c.tokens(c.attribute(n,'class')).some(t=>/^container(?:-|$)/.test(t)))).filter(f=>f.id!=='columns'||nodes.every(n=>c.tokens(c.attribute(n,'class')).some(t=>/^col(?:-|$)/.test(t)))).map(f=>f.id):null;
            if(ids.length>1){
                ui.editable=nodes.every(n=>n.type!=='cms-component');classes(draft,nodes);
                const lists=nodes.map(rows), shared=lists[0].filter(row=>lists.every(list=>list.some(item=>key(item)===key(row)))&&cssApplies(ui.selectedTypes,row.name));
                ui.styleRows=shared.map(row=>{const values=lists.map(list=>list.find(item=>key(item)===key(row)).value),mixed=!values.every(v=>v===values[0]);return {...copy(row),id:crypto.randomUUID(),value:mixed?'':row.value,mixed};});
                if(!ui.styleRows.length)ui.styleRows=[c.blankRow()];
                for(const [field,property] of Object.entries({title:'title',name:'name',placeholder:'placeholder',value:'value',href:'href'})){const values=nodes.map(n=>c.attribute(n,property));ui.element[field]=values.every(v=>v===values[0])?values[0]:'';}
                const text=node=>node.content===undefined?[]:Array.isArray(node.content)?node.content:[node.content];
                ui.element.textEditable=nodes.every(n=>!['input','img','br','hr','cms-component'].includes(n.type)&&text(n).every(v=>typeof v==='string'));
                const texts=nodes.map(n=>text(n).join(''));ui.element.text=texts.every(v=>v===texts[0])?texts[0]:'';
            }
            ui.elementBaseline=copy(ui.element);ui.styleBaseline=copy(ui.styleRows);
        };
        const selectRoot=store.selectPropertyRoot;
        store.selectPropertyRoot=function(k){const ui=this.drafts[k].controls;ui.selectedIds=[];ui.selectionEmpty=false;selectRoot.call(this,k);};
        store.previewSelected=function(k,m){const d=this.drafts[k];if(!d?.loaded||d.loading||d.saving||d.codeError||k!==this.activeKey||m?.type!=='wa-component-select'||m.token!==d.previewToken)return false;
            const source=this.parsed(d),all=c.elements(source);if(!all.some(n=>n.editor_id===m.nodeId))return false;
            const previous=d.controls.selectedIds?.length?[...d.controls.selectedIds]:d.controls.selectedId?[d.controls.selectedId]:[];
            const ids=m.additive?(previous.includes(m.nodeId)?previous.filter(id=>id!==m.nodeId):[...previous,m.nodeId]):[m.nodeId];
            Object.assign(d.controls,{selectedIds:ids,selectedId:ids.at(-1)||null,selectionEmpty:!ids.length,rootIndex:all.findIndex(n=>n.editor_id===ids.at(-1))});c.sync(d,source);return true;};
        const singleStyles=store.stylesChanged;
        store.stylesChanged=function(k){const d=this.drafts[k];if((d?.controls.selectedCount||0)<=1)return singleStyles.call(this,k);if(!d.controls.editable||d.saving||d.codeError)return;
            const ui=d.controls,before=(ui.styleBaseline||[]).filter(r=>r.name.trim()),after=ui.styleRows.filter(r=>r.name.trim()),ops=[];
            for(const row of before)if(!after.some(r=>key(r)===key(row)))ops.push({key:key(row)});
            for(const row of after){const old=before.find(r=>key(r)===key(row));if(!old||comparable(row)!==comparable(old))ops.push({key:key(row),row:row.value.trim()?copy(row):null});}
            const source=this.parsed(d);
            for(const node of targets(d,source)){let own=rows(node);for(const op of ops){own=own.filter(r=>key(r)!==op.key);if(op.row)own.push(op.row);}c.setAttribute(node,'style',c.serializeStyles(own));const rules=own.filter(r=>r.pseudos?.length).map(({name,value,pseudos})=>({name,value,pseudos}));c.setAttribute(node,'style_rules',rules.length?rules:'');}
            ui.styleBaseline=copy(ui.styleRows);ui.stylesTouched=false;this.writeControlSource(k,source);
        };
        const singleClasses=store.classesChanged;
        store.classesChanged=function(k,value){const d=this.drafts[k];if((d?.controls.selectedCount||0)<=1)return singleClasses.call(this,k,value);if(!d.controls.editable||d.saving||d.codeError)return;
            const old=d.controls.classTokens,next=c.tokens(value.join(' ')),remove=old.filter(t=>!next.includes(t)),add=next.filter(t=>!old.includes(t)),source=this.parsed(d),nodes=targets(d,source);
            for(const node of nodes)c.setAttribute(node,'class',c.tokens([...c.tokens(c.attribute(node,'class')).filter(t=>!remove.includes(t)),...add].join(' ')).join(' '));classes(d,nodes);this.writeControlSource(k,source);};
        const singleBootstrap=store.bootstrapChanged;
        store.bootstrapChanged=function(k,field,value){const d=this.drafts[k];if((d?.controls.selectedCount||0)<=1)return singleBootstrap.call(this,k,field,value);if(!d.controls.editable||d.saving||d.codeError)return;
            const source=this.parsed(d),nodes=targets(d,source);for(const node of nodes)c.setAttribute(node,'class',c.replaceField(c.attribute(node,'class'),field,d.controls.breakpoint,value).join(' '));classes(d,nodes);this.writeControlSource(k,source);};
        const singleWidth=store.fillParentWidth,singleWidthEnabled=store.fullWidthEnabled;
        store.fullWidthEnabled=function(k){const d=this.drafts[k];return (d?.controls.selectedCount||0)>1?targets(d,this.parsed(d)).every(n=>c.isFullWidth(c.attribute(n,'class'),n.type)):singleWidthEnabled.call(this,k);};
        store.fillParentWidth=function(k,value=true){const d=this.drafts[k];if((d?.controls.selectedCount||0)<=1)return singleWidth.call(this,k,value);if(!d.controls.editable||d.saving||d.codeError)return;const source=this.parsed(d),nodes=targets(d,source);for(const node of nodes)c.setFullWidth(node,value);classes(d,nodes);this.writeControlSource(k,source);};
        const singleElement=store.elementChanged;
        store.elementChanged=function(k){const d=this.drafts[k];if((d?.controls.selectedCount||0)<=1)return singleElement.call(this,k);if(!d.controls.editable||d.saving||d.codeError)return;
            const ui=d.controls,source=this.parsed(d);for(const node of targets(d,source)){for(const name of ['title','name','placeholder','value','href'])if(ui.commonAttributes[name]!==false&&ui.element[name]!==ui.elementBaseline[name])c.setAttribute(node,name,ui.element[name]);if(ui.element.textEditable&&ui.element.text!==ui.elementBaseline.text)node.content=ui.element.text;}
            ui.elementBaseline=copy(ui.element);this.writeControlSource(k,source);};
    }};
})();
