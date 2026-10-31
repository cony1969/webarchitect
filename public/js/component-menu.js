(() => {
    'use strict';
    const clone = value => JSON.parse(JSON.stringify(value));
    const children = node => node.content === undefined ? [] : Array.isArray(node.content) ? node.content : [node.content];
    const safeUrl = value => !/[\x00-\x20\x7f\\]/.test(value) && !value.startsWith('//') && (!/^[a-z][a-z0-9+.-]*:/i.test(value) || /^(https?:|mailto:|tel:)/i.test(value));
    window.waMenu = {safeUrl,install(store) {
        const c=window.waComponentControls;
        const anchor=node=>c.elements({objects:node}).find(n=>n.type==='a');
        const text=node=>children(node).map(child=>typeof child==='string'?child:text(child)).join('');
        const isMenu=node=>{
            const list=children(node).filter(n=>typeof n!=='string');
            if(['ul','ol'].includes(node.type))return list.every(item=>item.type==='li'&&anchor(item));
            return (node.type==='nav'||c.tokens(c.attribute(node,'class')).includes('nav'))&&list.every(item=>item.type==='a');
        };
        store.menuTargets=function(k){const d=this.drafts[k];if(!d?.loaded||d.codeError)return[];return c.elements(this.parsed(d)).filter(isMenu).map(n=>({id:n.editor_id,label:c.attribute(n,'editor_label')||c.attribute(n,'aria-label')||n.type+' · '+c.attribute(n,'class')}));};
        store.canMenu=function(k){return this.menuTargets(k).length>0;};
        store.openMenu=function(k,targetId=null){const d=this.drafts[k];if(!d?.loaded||d.loading||d.saving||d.codeError)return;
            const source=this.parsed(d),elements=c.elements(source),targets=this.menuTargets(k);if(!targets.length){d.error='Tento komponent zatiaľ neobsahuje upraviteľný zoznam menu.';return;}
            const selected=elements.find(n=>n.editor_id===d.controls.selectedId);
            const near=targets.find(t=>t.id===targetId)||targets.find(t=>t.id===selected?.editor_id)||targets.find(t=>c.elements({objects:elements.find(n=>n.editor_id===t.id)}).some(n=>n.editor_id===selected?.editor_id))||targets[0];
            const target=elements.find(n=>n.editor_id===near.id);
            d.menu={targetId:near.id,baseline:d.code,error:'',items:children(target).filter(n=>typeof n!=='string').map(wrapper=>{const a=anchor(wrapper);return{id:a.editor_id,label:text(a),href:c.attribute(a,'href')||'#',newTab:c.attribute(a,'target')==='_blank',wrapper:clone(wrapper)};})};
        };
        store.addMenuItem=function(k){const d=this.drafts[k],menu=d?.menu;if(!menu||d.saving)return;menu.items.push({id:crypto.randomUUID(),label:'Nová položka',href:'#',newTab:false,wrapper:null});};
        store.moveMenuItem=function(k,index,offset){const list=this.drafts[k]?.menu?.items;if(!list||index+offset<0||index+offset>=list.length)return;const [row]=list.splice(index,1);list.splice(index+offset,0,row);};
        store.applyMenu=function(k){const d=this.drafts[k],menu=d?.menu;if(!menu||d.saving||d.loading)return;
            if(d.code!==menu.baseline){menu.error='Komponent sa medzitým zmenil. Zatvorte modal a načítajte položky znova.';return;}
            if(menu.items.length>100||menu.items.some(row=>!row.label.trim()||row.label.length>200||row.href.length>2000||!safeUrl(row.href))){menu.error='Zadajte názov každej položky a platnú adresu (napr. #kontakt, /kontakt alebo https://…). Najviac 100 položiek.';return;}
            const source=this.parsed(d),target=c.elements(source).find(n=>n.editor_id===menu.targetId);if(!target||!isMenu(target)){menu.error='Zoznam menu už neexistuje.';return;}
            const prototype=children(target).find(n=>typeof n!=='string');
            const fresh=node=>{if(typeof node==='string')return;node.editor_id=crypto.randomUUID();for(const child of children(node))fresh(child);};
            target.content=menu.items.map(row=>{
                let wrapper=row.wrapper?clone(row.wrapper):prototype?clone(prototype):['ul','ol'].includes(target.type)?{type:'li',class:'nav-item',content:[{type:'a',class:'nav-link'}]}:{type:'a',class:'nav-link'};
                if(!row.wrapper){fresh(wrapper);const a=anchor(wrapper);a.editor_id=row.id;c.setAttribute(a,'class',c.tokens(c.attribute(a,'class')).filter(t=>t!=='active').join(' '));c.setAttribute(a,'aria-current','');}
                const a=anchor(wrapper);a.content=row.label.trim();c.setAttribute(a,'href',row.href||'#');c.setAttribute(a,'target',row.newTab?'_blank':'');c.setAttribute(a,'rel',row.newTab?'noopener noreferrer':'');return wrapper;
            });
            d.controls.selectedIds=[target.editor_id];d.controls.selectedId=target.editor_id;d.controls.selectionEmpty=false;d.code=JSON.stringify(source,null,4);this.updateDocument(k,false);d.menu=null;d.notice='Položky menu sú pripravené. Kliknutím na položku v náhľade upravíte jej vzhľad. Zmeny potvrďte uložením komponentu.';
        };
        const activate=store.activate,apply=store.apply;
        const pending=(s,k)=>{if(s.pendingMenuId&&s.drafts[k]?.id===s.pendingMenuId&&s.drafts[k]?.loaded){s.pendingMenuId=null;s.openMenu(k);}};
        store.activate=function(tab){activate.call(this,tab);if(this.activeKey)pending(this,this.activeKey);};
        store.apply=function(k,data){apply.call(this,k,data);pending(this,k);};
    }};
})();
