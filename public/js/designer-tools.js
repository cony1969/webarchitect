(() => {
    'use strict';
    const rowsFor = node => node.type === 'cms-component'
        ? Object.entries(node.attributes.instance_style || {}).map(([name, value]) => ({name, value}))
        : window.waComponentControls.styleRows(node.attributes.style || '');
    const commonValue = values => values.length && values.every(value => value === values[0]) ? values[0] : '';
    const colorProperties = { 'text-color': 'color', 'background-color': 'background-color' };
    window.waDesignerColorProperty = action => Object.hasOwn(colorProperties, action) ? colorProperties[action] : null;
    window.waDesignerCanStyle = (store, node) => !!node && (node.type !== 'cms-component'
        || store.catalog.components.find(component => component.id === node.attributes.component_id)?.root_count === 1);

    document.addEventListener('alpine:init',()=> {
        Alpine.data('waDesignerProperties', name => ({
            get store(){return Alpine.store(name);},get draft(){return this.store.current;},get nodes(){return this.store.selectedNodes(this.store.activeKey);},
            get node(){return this.nodes.length===1?this.nodes[0]:null;},
            get canStyle(){return this.nodes.length>0 && this.nodes.every(node => window.waDesignerCanStyle(this.store, node));},
            get styleDisabled(){return !this.canStyle || !this.draft?.loaded || this.draft.loading || this.draft.saving || this.draft.cleanPreview;},
            get canWidth(){return this.nodes.length>0&&this.nodes.every(n=>n.type==='cms-component'&&this.store.catalog.components.find(c=>c.id===n.attributes.component_id)?.is_container);},
            get canHeight(){return this.nodes.length>0&&this.nodes.every(n=>n.type==='cms-component'&&n.attributes.content_target==='root');},
            common(attribute){const values=this.nodes.map(n=>n.attributes[attribute]??'');return values.length&&values.every(v=>v===values[0])?values[0]:'';},
            commonStyle(property) {
                return commonValue(this.nodes.map(node => rowsFor(node).find(row => row.name === property)?.value || ''));
            },
            colorValue(property) {
                return this.commonStyle(property).replace(/\s*!important\s*$/i, '');
            },
            boxValues() {
                const values = this.nodes.map(node => window.waBoxModel.read(rowsFor(node)));
                return Object.fromEntries(Object.keys(values[0] || {}).map(name =>
                    [name, commonValue(values.map(box => box[name]))]));
            },
            setStyle(property, value) { this.setStyles([[property, value.trim()]]); },
            setStyles(entries, box = false) {
                if (this.styleDisabled) return;
                const controls = window.waComponentControls;
                const model = window.waBoxModel;
                for (const node of this.nodes) {
                    const rows = rowsFor(node);
                    const updates = box ? model.withBorderStyles(rows, entries) : entries;
                    const classes = controls.tokens(node.attributes.class || '');
                    for (const [name, value] of updates) {
                        const overridesUtility = ['color', 'background-color'].includes(name) || model.important(rows, name, classes);
                        model.upsert(rows, name, value, node.type !== 'cms-component' && overridesUtility);
                    }
                    if (node.type === 'cms-component') {
                        if (rows.length) node.attributes.instance_style = Object.fromEntries(rows.map(({name, value}) => [name, value]));
                        else delete node.attributes.instance_style;
                    } else if (rows.length) node.attributes.style = controls.serializeStyles(rows);
                    else delete node.attributes.style;
                }
                this.store.changed(this.store.activeKey);
            },
            classes(){const c=window.waComponentControls,lists=this.nodes.map(n=>c.tokens(n.attributes[n.type==='cms-component'?'instance_classes':'class']||''));return lists.length?lists[0].filter(token=>lists.every(list=>list.includes(token))).join(' '):'';},
            setClasses(value){const c=window.waComponentControls,old=c.tokens(this.classes()),next=c.tokens(value),remove=old.filter(t=>!next.includes(t)),add=next.filter(t=>!old.includes(t));for(const node of this.nodes){const key=node.type==='cms-component'?'instance_classes':'class';node.attributes[key]=c.tokens([...c.tokens(node.attributes[key]||'').filter(t=>!remove.includes(t)),...add].join(' ')).join(' ');}this.store.changed(this.store.activeKey);},
            toggle(attribute){const enabled=!this.nodes.every(n=>!!n.attributes[attribute]);for(const node of this.nodes)node.attributes[attribute]=enabled;this.store.changed(this.store.activeKey);},
        }));
    });
})();
