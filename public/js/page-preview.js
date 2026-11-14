(() => {
    'use strict';
    const emit = (name, detail) => window.dispatchEvent(new CustomEvent(name, {detail}));
    const viewports = {desktop: null, tablet: 768, mobile: 390};
    const searchText = value => String(value || '').normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();

    document.addEventListener('alpine:init', () => {
        const store = window.waCreateDesignerStore();
        const {ensure, apply, changed, openComponent} = store;
        store.ensure = function(key, id = null) {
            const draft = ensure.call(this, key, {layoutId:id});
            draft.data ||= {name:'', components:[]};
            draft.pageId ||= id;
            draft.layoutChoice ??= ''; draft.insertId ??= '';
            draft.history ??= {past: [], future: [], current: ''};
            draft.panel ??= '';
            draft.search ??= '';
            draft.viewport ??= 'desktop';
            draft.cleanPreview ??= false;
            draft.focusMode ??= false;
            return draft;
        };

        store.renderPreview = function(draft, source = draft.previewSource) {
            if (!source) return;
            if (!draft.form.document.nodes.length) draft.cleanPreview = false;
            draft.previewSource = source;
            draft.preview = window.waComponentPreview(source, {
                nestedContainers: !draft.cleanPreview,
                pageDesigner: true,
                cleanPreview: draft.cleanPreview,
                selectionToken: draft.cleanPreview ? null : draft.previewToken,
                selectedId: draft.selectedId,
                selectedIds: draft.selectedIds,
            });
        };

        store.recordHistory = function(key) {
            const draft = this.drafts[key];
            if (!draft?.loaded || draft.saving || draft.loading) return;
            const current = JSON.stringify(draft.form);
            if (current === draft.history.current) return;
            if (draft.history.current) draft.history.past.push(draft.history.current);
            draft.history.future = [];
            draft.history.current = current;
            while (draft.history.past.length > 1 && (draft.history.past.length > 40
                || draft.history.past.reduce((size, entry) => size + entry.length, current.length) > 8_000_000)) {
                draft.history.past.shift();
            }
        };

        store.changed = function(key) {
            this.recordHistory(key);
            changed.call(this, key);
        };

        store.restoreHistory = function(key, direction) {
            const draft = this.drafts[key];
            if (!draft?.loaded || draft.loading || draft.saving) return;
            this.recordHistory(key);
            const {history} = draft;
            const undo = direction === 'undo';
            const source = undo ? history.past : history.future;
            const target = undo ? history.future : history.past;
            if (!source.length) return;
            target.push(history.current);
            history.current = source.pop();
            draft.form = JSON.parse(history.current);
            draft.layoutChoice = draft.form.layout_id || '';
            draft.selectedIds = draft.selectedIds.filter(id => this.find(draft, id));
            draft.selectedId = draft.selectedIds.at(-1) || null;
            draft.error = '';
            changed.call(this, key);
        };

        store.setPanel = function(key, panel) {
            const draft = this.drafts[key];
            if (!draft) return;
            draft.panel = draft.panel === panel ? '' : panel;
            draft.search = '';
        };

        store.library = function(key, kind) {
            const draft = this.drafts[key];
            const term = searchText(draft?.search).trim();
            const catalog = key === this.activeKey ? this.catalog : draft?.catalog || this.catalog;
            const items = catalog[kind] || [];
            return items.filter(item => searchText(`${item.name} ${item.category || ''}`).includes(term));
        };

        store.componentGroups = function(key) {
            const groups = new Map();
            for (const item of this.library(key, 'components')) {
                const category = item.category || 'Ostatné';
                if (!groups.has(category)) groups.set(category, []);
                groups.get(category).push(item);
            }
            return [...groups].map(([name, items]) => ({name, items}));
        };

        store.insertionPoint = function(key) {
            const draft = this.drafts[key];
            if (!draft) return null;
            let location = this.locate(draft, draft.selectedId);
            if (!location) return {nodes: draft.form.document.nodes, index: draft.form.document.nodes.length, label: 'Na koniec stránky'};
            const labels = new Map(this.rows(key).map(row => [row.id, row.label]));
            if (this.acceptsChildren(location.node)) {
                return {nodes: location.node.children, index: location.node.children.length, label: 'Dovnútra: ' + labels.get(location.node.id)};
            }
            while (location.parentId && !this.acceptsChildren(this.find(draft, location.parentId))) {
                location = this.locate(draft, location.parentId);
            }
            return {nodes: location.siblings, index: location.index + 1, label: 'Za: ' + labels.get(location.node.id)};
        };

        store.insertPageNode = function(key, node) {
            const draft = this.drafts[key];
            if (!draft?.loaded || draft.loading || draft.saving) return;
            const point = this.insertionPoint(key);
            point.nodes.splice(point.index, 0, node);
            if (!this.structureAllowed(draft.form.document)) {
                point.nodes.splice(point.index, 1);
                draft.error = 'Stránka prekračuje limit obsahu alebo vnorenia.';
                return;
            }
            draft.selectedId = node.id;
            draft.selectedIds = [node.id];
            draft.error = '';
            this.changed(key);
        };

        store.sibling = function(key, id, offset) {
            const location = this.locate(this.drafts[key], id);
            if (!location) return null;
            const nodes = location.siblings.filter(node => typeof node !== 'string');
            return nodes[nodes.findIndex(node => node.id === id) + offset] || null;
        };

        store.reorder = function(key, id, offset) {
            if (offset !== -1 && offset !== 1) return;
            const location = this.locate(this.drafts[key], id);
            const neighbor = this.sibling(key, id, offset);
            if (!location || !neighbor || !this.select(key, id)) return;
            const index = location.siblings.findIndex(node => node.id === neighbor.id);
            location.siblings[index] = location.node;
            location.siblings[location.index] = neighbor;
            this.changed(key);
        };
        store.activate = async function(tab) {
            this.activeKey = tab?.mode === 'page' && tab.pageId ? tab.id : null;
            if (!this.activeKey) return;
            const draft = this.ensure(tab.id, tab.pageId);
            if(draft.catalog)this.catalog=draft.catalog;
            if (!draft.loaded && !draft.loading) await this.load(tab.id);
            else if(draft.loaded){await this.loadCatalog();this.preview(tab.id,++draft.sequence);}
            emit('project-editor-focused', {});
        };
        store.apply = function(key, data) {
            if (!data.document) {this.ensure(key, data.id); if (!this.dirty(key)) this.load(key); return;}
            apply.call(this, key, data);
            const draft = this.drafts[key];
            draft.data = data;
            draft.pageId = data.id;
            draft.layoutChoice = data.layout_id || '';
            if (data.layout_id) draft.form.layout_id = data.layout_id;
            draft.baseline = JSON.stringify(draft.form);
            draft.history = {past: [], future: [], current: draft.baseline};
            this.renderPreview(draft, data.preview);
        };
        store.load = async function(key) {
            const draft = this.drafts[key]; if (!draft?.id || draft.loading || draft.saving) return;
            draft.loading=true; draft.error=''; draft.reloadOpen=false;
            try {const result=await this.request('/api/cms/page-designer/'+draft.id); if(this.drafts[key]!==draft)return; draft.catalog=result.catalog; if(this.activeKey===key)this.catalog=result.catalog; this.catalogLoaded=true; this.apply(key,result.data);}
            catch(error){draft.error=error.message;} finally{draft.loading=false;}
        };
        store.loadCatalog = async function() {
            const draft=this.current; if(!draft?.id)return;
            try {const result=await this.request('/api/cms/page-designer/'+draft.id);draft.catalog=result.catalog;if(this.current===draft)this.catalog=result.catalog;this.catalogLoaded=true;}
            catch(error){this.catalogError=error.message;}
        };
        store.preview = async function(key, sequence) {
            const draft=this.drafts[key];if(!draft?.id||draft.sequence!==sequence)return;
            try{const result=await this.request('/api/cms/page-designer/'+draft.id+'/preview',{method:'POST',body:JSON.stringify({document:draft.form.document})});if(this.drafts[key]!==draft||draft.sequence!==sequence)return;
                this.renderPreview(draft, result.data.preview);draft.previewError='';}
            catch(error){if(this.drafts[key]===draft&&draft.sequence===sequence)draft.previewError=error.message;}
        };
        store.chooseLayout = async function(key) {
            const draft=this.drafts[key];if(!draft?.layoutChoice||draft.loading||draft.saving)return;
            this.recordHistory(key);
            draft.loading=true;draft.error='';
            clearTimeout(draft.timer);
            draft.sequence++;
            try{const result=await this.request('/api/cms/page-designer/'+draft.id+'/layout',{method:'POST',body:JSON.stringify({layout_id:draft.layoutChoice})});
                if(this.drafts[key]!==draft)return;
                draft.form.document=result.data.document;draft.form.layout_id=result.data.layout_id;draft.selectedId=null;draft.selectedIds=[];draft.layoutOpen=false;
                this.renderPreview(draft, result.data.preview);
                draft.previewError='';
                draft.loading=false;
                this.recordHistory(key);
                draft.panel='';
                draft.notice='Layout je pripravený. Vložte obsah a uložte stránku.';}
            catch(error){draft.error=error.message;}finally{draft.loading=false;}
        };
        store.insertComponent = function(key, componentId = this.drafts[key]?.insertId) {
            const draft = this.drafts[key];
            const catalog = key === this.activeKey ? this.catalog : draft?.catalog || this.catalog;
            const source = catalog.components.find(item => item.id === componentId);
            if (!source) return;
            const attributes = {component_id: source.id};
            if (source.content_target) attributes.content_target = source.content_target;
            this.insertPageNode(key, {id: crypto.randomUUID(), type: 'cms-component', attributes, children: []});
        };
        store.addPageText = function(key) {
            this.insertPageNode(key, {id: crypto.randomUUID(), type: 'p', attributes: {}, children: ['Váš text']});
        };
        store.openComponent = async function(key, menu = false) {
            const draft=this.drafts[key],node=this.selected(key);if(!draft?.loaded||draft.loading||draft.saving)return;if(node?.type!=='cms-component'){openComponent.call(this,key);return;}
            draft.saving=true;draft.error='';
            try{const result=await this.request('/api/cms/page-designer/'+draft.id+'/component',{method:'POST',body:JSON.stringify({component_id:node.attributes.component_id,revision:draft.revision})});
                if(this.drafts[key]!==draft)return;draft.catalog=result.catalog;if(this.activeKey===key)this.catalog=result.catalog;if(node.attributes.component_id!==result.data.id){node.attributes.component_id=result.data.id;draft.saving=false;this.changed(key);}
                if(menu) Alpine.store('componentEditor').pendingMenuId=result.data.id;
                emit('add-new-tab',{title:result.data.name,mode:'component',componentId:result.data.id,componentPath:result.data.item_path});}
            catch(error){draft.error=error.message;}finally{draft.saving=false;}
        };
        store.save = async function(key) {
            const draft=this.drafts[key];if(!draft?.loaded||draft.loading||draft.saving)return;
            draft.saving=true;draft.error='';clearTimeout(draft.timer);draft.sequence++;
            try{const result=await this.request('/api/cms/page-designer/'+draft.id,{method:'PUT',body:JSON.stringify({...draft.form,revision:draft.revision})});if(this.drafts[key]!==draft)return;draft.catalog=result.catalog;if(this.activeKey===key)this.catalog=result.catalog;this.apply(key,result.data);draft.notice='Stránka je uložená.';emit('cms-project-tree-updated',result.project_tree);emit('page-document-saved',{key,document:result.data});}
            catch(error){draft.error=error.message;}finally{draft.saving=false;}
        };
        Alpine.store('pagePreview', store);
        Alpine.data('waPageForm', (key,id) => ({key,handler:null,projectTree:window.sidebarProjectsData || [],get store(){return this.$store.pagePreview;},get draft(){return this.store.ensure(key,id);},init(){
            this.handler=event=>{if(this.draft.cleanPreview||event.source!==this.$refs.preview?.contentWindow||event.origin!=='null')return;if(event.data?.type==='wa-layout-action')this.store.previewAction(key,event.data);else this.store.previewSelected(key,event.data);};
            window.addEventListener('message',this.handler);this.$watch('draft.selectedIds',()=>this.syncSelection());this.$watch('draft.selectedId',()=>this.syncSelection());
            this.$watch('draft.form.name', () => this.store.recordHistory(key));
            this.$watch('draft.focusMode', () => this.setFocusMode());
            this.$watch('store.activeKey', () => this.setFocusMode());
        },
        get pageGroups(){
            const project = this.projectTree.find(item => item.id === this.draft.data.project_legacy_id);
            if (!project) return [];
            return project.domains.map(domain => ({
                id: domain.id,
                name: domain.name,
                pages: domain.pages.map(page => ({
                    id: window.sidebarPageIds?.[page.id],
                    legacyId: page.id,
                    name: page.name,
                    projectId: project.id,
                    domainId: domain.id,
                })).filter(page => page.id),
            })).filter(domain => domain.pages.length);
        },
        openProjectPage(page){
            if (!page.id || page.id === this.draft.id) return;
            emit('add-new-tab', {
                title: page.name, mode: 'page', pageId: page.id,
                page: {id: page.legacyId}, project: {id: page.projectId}, domain: {id: page.domainId},
            });
        },
        get viewportWidth(){return viewports[this.draft.viewport] || null;},
        setFocusMode(){
            if (this.store.activeKey && this.store.activeKey !== key) return;
            this.$el.closest('.workspace-wrapper')?.classList.toggle('wa-builder-focused', !!this.store.activeKey && this.draft.focusMode);
        },
        togglePreview(){
            this.draft.cleanPreview = !this.draft.cleanPreview;
            this.store.renderPreview(this.draft);
        },
        syncSelection(){this.$refs.preview?.contentWindow?.postMessage({type:'wa-layout-selection',token:this.draft.previewToken,nodeId:this.draft.selectedId,nodeIds:[...(this.draft.selectedIds || [])]},'*');},destroy(){
            window.removeEventListener('message',this.handler);
            if (this.store.activeKey === key || !this.store.activeKey) this.$el?.closest('.workspace-wrapper')?.classList.remove('wa-builder-focused');
        }}));
        window.addEventListener('component-document-saved',()=>{const s=Alpine.store('pagePreview');if(s.current){s.loadCatalog();s.preview(s.activeKey,++s.current.sequence);}});
        window.addEventListener('beforeunload',event=>{const s=Alpine.store('pagePreview');if(Object.keys(s.drafts).some(key=>s.dirty(key))){event.preventDefault();event.returnValue='';}});
    });
})();
