(() => {
    'use strict';
    const emit = (name, detail) => window.dispatchEvent(new CustomEvent(name, {detail}));
    document.addEventListener('alpine:init', () => {
        const store = window.waCreateDesignerStore();
        const ensure = store.ensure, apply = store.apply, openComponent = store.openComponent;
        store.ensure = function(key, id = null) {
            const draft = ensure.call(this, key, {layoutId:id});
            draft.data ||= {name:'', components:[]};
            draft.pageId ||= id;
            draft.layoutChoice ??= ''; draft.insertId ??= '';
            return draft;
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
            const draft = this.drafts[key]; draft.preview=window.waComponentPreview(data.preview,{nestedContainers:true,pageDesigner:true,selectionToken:draft.previewToken,selectedId:draft.selectedId,selectedIds:draft.selectedIds}); draft.data = data; draft.pageId = data.id; draft.layoutChoice = data.layout_id || '';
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
                draft.preview=window.waComponentPreview(result.data.preview,{nestedContainers:true,pageDesigner:true,selectionToken:draft.previewToken,selectedId:draft.selectedId,selectedIds:draft.selectedIds});draft.previewError='';}
            catch(error){if(this.drafts[key]===draft&&draft.sequence===sequence)draft.previewError=error.message;}
        };
        store.chooseLayout = async function(key) {
            const draft=this.drafts[key];if(!draft?.layoutChoice||draft.loading||draft.saving)return;
            draft.loading=true;draft.error='';
            try{const result=await this.request('/api/cms/page-designer/'+draft.id+'/layout',{method:'POST',body:JSON.stringify({layout_id:draft.layoutChoice})});
                draft.form.document=result.data.document;draft.form.layout_id=result.data.layout_id;draft.selectedId=null;draft.selectedIds=[];draft.layoutOpen=false;
                draft.preview=window.waComponentPreview(result.data.preview,{nestedContainers:true,pageDesigner:true,selectionToken:draft.previewToken});draft.notice='Layout je pripravený. Vložte obsah a uložte stránku.';}
            catch(error){draft.error=error.message;}finally{draft.loading=false;}
        };
        store.insertComponent = function(key) {
            const draft=this.drafts[key], source=this.catalog.components.find(c=>c.id===draft?.insertId);
            if(!source||!draft.loaded||draft.loading||draft.saving)return;
            const parent=this.selected(key);
            if(parent&&!this.acceptsChildren(parent)){draft.error='Vyberte obsahovú oblasť alebo tlačidlom zrušte výber a vložte komponent na koniec stránky.';return;}
            const node={id:crypto.randomUUID(),type:'cms-component',attributes:{component_id:source.id,...(source.content_target?{content_target:source.content_target}:{})},children:[]};
            (parent?parent.children:draft.form.document.nodes).push(node);draft.selectedId=node.id;draft.selectedIds=[node.id];draft.error='';this.changed(key);
        };
        store.addPageText = function(key) {
            const draft=this.drafts[key], parent=this.selected(key);if(!draft?.loaded||draft.loading||draft.saving)return;
            if(parent&&!this.acceptsChildren(parent)){draft.error='Pre text vyberte obsahovú oblasť.';return;}
            const node={id:crypto.randomUUID(),type:'p',attributes:{},children:['Váš text']};(parent?parent.children:draft.form.document.nodes).push(node);draft.selectedId=node.id;draft.selectedIds=[node.id];this.changed(key);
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
        Alpine.data('waPageForm', (key,id) => ({key,handler:null,get store(){return this.$store.pagePreview;},get draft(){return this.store.ensure(key,id);},init(){
            this.handler=event=>{if(event.source!==this.$refs.preview?.contentWindow||event.origin!=='null')return;if(event.data?.type==='wa-layout-action')this.store.previewAction(key,event.data);else this.store.previewSelected(key,event.data);};
            window.addEventListener('message',this.handler);this.$watch('draft.selectedIds',()=>this.syncSelection());this.$watch('draft.selectedId',()=>this.syncSelection());
        },syncSelection(){this.$refs.preview?.contentWindow?.postMessage({type:'wa-layout-selection',token:this.draft.previewToken,nodeId:this.draft.selectedId,nodeIds:[...(this.draft.selectedIds || [])]},'*');},destroy(){window.removeEventListener('message',this.handler);}}));
        window.addEventListener('component-document-saved',()=>{const s=Alpine.store('pagePreview');if(s.current){s.loadCatalog();s.preview(s.activeKey,++s.current.sequence);}});
        window.addEventListener('beforeunload',event=>{const s=Alpine.store('pagePreview');if(Object.keys(s.drafts).some(key=>s.dirty(key))){event.preventDefault();event.returnValue='';}});
    });
})();
