(() => {
    'use strict';
    document.addEventListener('alpine:init',()=> {
        Alpine.data('waDesignerProperties', name => ({
            get store(){return Alpine.store(name);},get draft(){return this.store.current;},get nodes(){return this.store.selectedNodes(this.store.activeKey);},
            get node(){return this.nodes.length===1?this.nodes[0]:null;},
            get canStyle(){return this.nodes.length>0&&this.nodes.every(n=>n.type!=='cms-component'||this.store.catalog.components.find(c=>c.id===n.attributes.component_id)?.root_count===1);},
            get canWidth(){return this.nodes.length>0&&this.nodes.every(n=>n.type==='cms-component'&&this.store.catalog.components.find(c=>c.id===n.attributes.component_id)?.is_container);},
            get canHeight(){return this.nodes.length>0&&this.nodes.every(n=>n.type==='cms-component'&&n.attributes.content_target==='root');},
            common(attribute){const values=this.nodes.map(n=>n.attributes[attribute]??'');return values.length&&values.every(v=>v===values[0])?values[0]:'';},
            commonStyle(property){const values=this.nodes.map(n=>n.type==='cms-component'?n.attributes.instance_style?.[property]||'':window.waComponentControls.styleRows(n.attributes.style||'').find(r=>r.name===property)?.value||'');return values.length&&values.every(v=>v===values[0])?values[0]:'';},
            setStyle(property,value){for(const node of this.nodes){if(node.type==='cms-component'){node.attributes.instance_style||={};if(value.trim())node.attributes.instance_style[property]=value.trim();else delete node.attributes.instance_style[property];}else{const c=window.waComponentControls,rows=c.styleRows(node.attributes.style||'').filter(r=>r.name!==property);if(value.trim())rows.push({name:property,value:value.trim()});node.attributes.style=c.serializeStyles(rows);}}this.store.changed(this.store.activeKey);},
            classes(){const c=window.waComponentControls,lists=this.nodes.map(n=>c.tokens(n.attributes[n.type==='cms-component'?'instance_classes':'class']||''));return lists.length?lists[0].filter(token=>lists.every(list=>list.includes(token))).join(' '):'';},
            setClasses(value){const c=window.waComponentControls,old=c.tokens(this.classes()),next=c.tokens(value),remove=old.filter(t=>!next.includes(t)),add=next.filter(t=>!old.includes(t));for(const node of this.nodes){const key=node.type==='cms-component'?'instance_classes':'class';node.attributes[key]=c.tokens([...c.tokens(node.attributes[key]||'').filter(t=>!remove.includes(t)),...add].join(' ')).join(' ');}this.store.changed(this.store.activeKey);},
            toggle(attribute){const enabled=!this.nodes.every(n=>!!n.attributes[attribute]);for(const node of this.nodes)node.attributes[attribute]=enabled;this.store.changed(this.store.activeKey);},
        }));
    });
})();
