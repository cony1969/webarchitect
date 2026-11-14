(() => {
    'use strict';
    const clone = value => JSON.parse(JSON.stringify(value));
    const empty = () => ({ schema_version: 1, nodes: [], css: '', js: '' });
    const emit = (name, detail) => window.dispatchEvent(new CustomEvent(name, { detail }));
    const colorAnchor = (frame, rect) => {
        if (!frame || !rect || ![rect.left, rect.top, rect.bottom].every(Number.isFinite)) return null;
        const bounds = frame.getBoundingClientRect();
        return {
            left: bounds.left + frame.clientLeft + rect.left,
            top: bounds.top + frame.clientTop + rect.top,
            bottom: bounds.top + frame.clientTop + rect.bottom,
        };
    };
    // The sandbox runs only this editor bridge; component JavaScript stays disabled.
    window.waLayoutPreviewScript = `(() => {
        const token = document.body.dataset.waPreviewToken;
        let selectedIds = [], primaryId = null;
        let selectedCaptions = [];
        const positionCaption = (caption, selected) => {
            if (!caption) return;
            caption.style.removeProperty('--wa-caption-left');
            caption.style.removeProperty('--wa-caption-top');
            caption.style.removeProperty('--wa-caption-max-width');
            const {clientWidth, clientHeight} = document.documentElement;
            const margin = 4;
            if (selected) caption.style.setProperty('--wa-caption-max-width', (clientWidth - 2 * margin) + 'px');
            caption.style.transform = '';
            if (caption.getBoundingClientRect().top < 2) caption.style.transform = 'none';
            if (!selected) return;

            const bounds = caption.getBoundingClientRect();
            const anchor = caption.parentElement.getBoundingClientRect();
            if (anchor.bottom <= 0 || anchor.top >= clientHeight || anchor.right <= 0 || anchor.left >= clientWidth) return;
            const left = Math.max(margin, Math.min(bounds.left, clientWidth - bounds.width - margin));
            const top = Math.max(margin, Math.min(bounds.top, clientHeight - bounds.height - margin));
            caption.style.setProperty('--wa-caption-left', (12 + left - bounds.left) + 'px');
            caption.style.setProperty('--wa-caption-top', (top - bounds.top) + 'px');
        };
        const select = (nodeId, ids = null) => {
            primaryId = nodeId;
            selectedIds = Array.isArray(ids) ? ids : nodeId ? [nodeId] : [];
            const objects = [...document.querySelectorAll('.wa-preview-selectable')];
            const primary = objects.find(object=>object.dataset.waLayoutNode===nodeId);
            selectedCaptions = [];
            for (const container of objects) {
                const selected = selectedIds.includes(container.dataset.waLayoutNode);
                container.classList.toggle('wa-preview-selected', selected);
                container.classList.toggle('wa-preview-primary', container===primary);
                container.classList.toggle('wa-preview-selection-ancestor', objects.some(object=>object!==container&&selectedIds.includes(object.dataset.waLayoutNode)&&container.contains?.(object)));
                container.classList.toggle('wa-preview-primary-ancestor', container!==primary&&!!primary&&!!container.contains?.(primary));
                const caption = [...container.children].find(child => child.classList.contains('wa-preview-caption'));
                const label = caption?.tagName === 'BUTTON' ? caption : caption?.querySelector?.('.wa-preview-caption-label');
                label?.setAttribute('aria-pressed', String(selected));
                positionCaption(caption, selected);
                if (selected && caption) {
                    selectedCaptions.push(caption);
                    const {color, backgroundColor} = getComputedStyle(container);
                    caption.querySelector('[data-wa-layout-action=text-color] .wa-preview-color-swatch')
                        ?.style.setProperty('--wa-preview-color', color);
                    caption.querySelector('[data-wa-layout-action=background-color] .wa-preview-color-swatch')
                        ?.style.setProperty('--wa-preview-color', backgroundColor);
                }
            }
        };
        document.addEventListener('click', event => {
            const caption = event.target.closest('button[data-wa-select-node]');
            const object = caption ? null : event.target.closest('.wa-preview-selectable[data-wa-layout-node]');
            if (!caption && !object) return;
            event.preventDefault(); event.stopPropagation();
            const action = caption?.dataset.waLayoutAction;
            const message = {type: action ? 'wa-layout-action' : 'wa-layout-select', token, nodeId: caption ? caption.dataset.waSelectNode : object.dataset.waLayoutNode};
            if (action) message.action = action;
            else if (event.metaKey || event.ctrlKey) message.additive = true;
            if (action === 'text-color' || action === 'background-color') {
                const {left, top, bottom} = caption.getBoundingClientRect();
                message.anchor = {left, top, bottom};
            }
            parent.postMessage(message, '*');
        }, true);
        window.addEventListener('message', event => {
            if (event.source === parent && event.data?.type === 'wa-layout-selection' && event.data.token === token) select(event.data.nodeId, event.data.nodeIds);
        });
        window.addEventListener('resize', () => select(primaryId, selectedIds));
        window.addEventListener('load', () => select(primaryId, selectedIds), {once: true});
        let positionFrame;
        window.addEventListener('scroll', () => {
            if (positionFrame || !selectedCaptions.length) return;
            positionFrame = requestAnimationFrame(() => {
                positionFrame = null;
                selectedCaptions.forEach(caption => positionCaption(caption, true));
            });
        }, {capture: true, passive: true});
        select(document.body.dataset.waSelectedNode, document.body.dataset.waSelectedNodes ? JSON.parse(document.body.dataset.waSelectedNodes) : null);
    })();`;
    document.addEventListener('alpine:init', () => {
        window.waCreateDesignerStore = () => ({
            drafts: {}, activeKey: null, catalog: { layouts: [], components: [] }, catalogLoaded: false, catalogPending: null, catalogError: '',
            get containers() { return this.catalog.components.filter(component => component.is_container !== false); },
            get current() { return this.activeKey ? this.drafts[this.activeKey] || null : null; },
            ensure(key, tab = {}) {
                if (!this.drafts[key]) this.drafts[key] = { id: tab.layoutId || null, form: { name: tab.title || 'Nový layout', document: empty() }, revision: 1,
                    baseline: '', loaded: !tab.layoutId, loading: false, saving: false, shared: false, error: '', notice: '', previewError: '', preview: '',
                    previewToken: crypto.randomUUID(), selectedIds: [], selectedId: null, componentId: '', sequence: 0, timer: null, reloadOpen: false, move: null };
                const state = this.drafts[key];
                if (!state.baseline) state.baseline = JSON.stringify(state.form);
                if (!state.preview) state.preview = window.waComponentPreview({ objects: [], css: '', js: '' }, { nestedContainers: true, selectionToken: state.previewToken, selectedId: state.selectedId, selectedIds: state.selectedIds });
                return state;
            },
            dirty(key) { const state = this.drafts[key]; return !!state && JSON.stringify(state.form) !== state.baseline; },
            async request(url, options = {}) {
                const response = await fetch(url, { ...options, headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.waProjectEditorConfig.csrf } });
                const body = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(Object.values(body.errors || {}).flat().join(' ') || body.message || 'Požiadavku sa nepodarilo dokončiť. Skúste to znova.');
                return body;
            },
            async loadCatalog() {
                if (this.catalogPending) return this.catalogPending;
                this.catalogPending = (async () => {
                    try { const result = await this.request('/api/cms/layouts'); this.catalog = result.data; this.catalogLoaded = true; this.catalogError = ''; }
                    catch (error) { this.catalogError = error.message; }
                    finally { this.catalogPending = null; }
                })();
                return this.catalogPending;
            },
            async activate(tab) {
                this.activeKey = tab?.mode === 'layout' ? tab.id : null;
                if (!this.activeKey) return;
                const key = tab.id, state = this.ensure(key, tab);
                emit('project-editor-focused', {});
                if (!this.catalogLoaded) await this.loadCatalog();
                if (this.drafts[key] !== state) return;
                // Restore older cards by title only when their saved ID is absent from the library.
                if (!tab.layoutNew && !this.dirty(key) && (!state.id || !state.loaded && !this.catalog.layouts.some(layout => layout.id === state.id))) {
                    const title = tab.title === 'tobbar + sidebar' ? 'topbar + sidebar' : tab.title;
                    const match = this.catalog.layouts.find(layout => layout.name === title);
                    if (match && state.id !== match.id) { state.id = match.id; state.loaded = false; }
                }
                if (state.id && !state.loaded && !state.loading) await this.load(key);
            },
            apply(key, data) {
                const state = this.ensure(key);
                state.sequence++; clearTimeout(state.timer);
                state.move = null;
                state.id = data.id; state.revision = data.revision; state.shared = data.shared;
                state.form = { name: data.name, document: clone(data.document) };
                state.baseline = JSON.stringify(state.form); state.loaded = true; state.error = ''; state.previewError = '';
                state.selectedIds = (state.selectedIds || []).filter(id=>this.find(state,id));
                if(!this.find(state,state.selectedId))state.selectedId=state.selectedIds.at(-1)||null;
                state.preview = window.waComponentPreview(data.preview, { nestedContainers: true, selectionToken: state.previewToken, selectedId: state.selectedId, selectedIds: state.selectedIds });
                if (!this.find(state, state.selectedId)) state.selectedId = null;
            },
            async load(key) {
                const state = this.drafts[key];
                if (!state?.id || state.loading || state.saving) return;
                state.loading = true; state.error = ''; state.reloadOpen = false;
                try { const result = await this.request('/api/cms/layouts/' + state.id); if (this.drafts[key] !== state) return; this.apply(key, result.data); emit('layout-document-loaded', { key, document: result.data }); }
                catch (error) { state.error = error.message; }
                finally { state.loading = false; }
            },
            changed(key) {
                const state = this.drafts[key]; if (!state || state.loading || state.saving) return;
                state.notice = ''; clearTimeout(state.timer); const sequence = ++state.sequence;
                state.timer = setTimeout(() => this.preview(key, sequence), 220);
            },
            async preview(key, sequence) {
                const state = this.drafts[key]; if (!state || state.sequence !== sequence) return;
                try {
                    const result = await this.request('/api/cms/layouts/preview', { method: 'POST', body: JSON.stringify({ document: state.form.document }) });
                    if (this.drafts[key] !== state || state.sequence !== sequence) return;
                    state.preview = window.waComponentPreview(result.data.preview, { nestedContainers: true, selectionToken: state.previewToken, selectedId: state.selectedId, selectedIds: state.selectedIds }); state.previewError = '';
                } catch (error) { if (this.drafts[key] === state && state.sequence === sequence) state.previewError = error.message; }
            },
            find(state, id) {
                const walk = nodes => { for (const node of nodes) { if (typeof node === 'string') continue; if (node.id === id) return node; const found = walk(node.children); if (found) return found; } return null; };
                return state ? walk(state.form.document.nodes) : null;
            },
            select(key, id, additive = false) {
                const state = this.drafts[key];
                if (!state || key !== this.activeKey || state.loading || state.saving || !this.find(state, id)) return false;
                const ids = state.selectedIds?.length ? [...state.selectedIds] : state.selectedId ? [state.selectedId] : [];
                state.selectedIds = additive ? (ids.includes(id) ? ids.filter(value=>value!==id) : [...ids,id]) : [id];
                state.selectedId = state.selectedIds.at(-1) || null;
                emit('project-editor-focused', {});
                return true;
            },
            previewSelected(key, message) {
                const state = this.drafts[key];
                if (!state || message?.type !== 'wa-layout-select' || message.token !== state.previewToken || typeof message.nodeId !== 'string') return false;
                return this.select(key, message.nodeId, !!message.additive);
            },
            previewAction(key, message, frame) {
                const state = this.drafts[key];
                if (!state?.loaded || state.loading || state.saving || message?.type !== 'wa-layout-action' || message.token !== state.previewToken) return false;
                const color = window.waDesignerColorProperty?.(message.action);
                if (!color && !['edit', 'move', 'duplicate', 'remove'].includes(message.action)) return false;
                if (color && !window.waDesignerCanStyle(this, this.find(state, message.nodeId))) return false;
                if (!this.select(key, message.nodeId)) return false;
                if (color) emit('wa-designer-color-open', {property: color, anchor: colorAnchor(frame, message.anchor)});
                if (message.action === 'edit') this.openComponent(key);
                if (message.action === 'move') this.beginMove(key);
                if (message.action === 'duplicate') this.duplicate(key);
                if (message.action === 'remove') this.remove(key);
                return true;
            },
            locate(state, id, nodes = state?.form.document.nodes || [], parentId = '') {
                for (let index = 0; index < nodes.length; index++) {
                    const node = nodes[index]; if (typeof node === 'string') continue;
                    if (node.id === id) return { node, siblings: nodes, index, parentId };
                    const found = this.locate(state, id, node.children, node.id); if (found) return found;
                }
                return null;
            },
            acceptsChildren(node) {
                return node?.type === 'cms-component' ? node.attributes.content_target === 'root' : ['div','section','article','main','header','footer','nav','aside'].includes(node?.type);
            },
            moveTargets(key) {
                const state = this.drafts[key], source = this.find(state, state?.move?.nodeId), excluded = new Set();
                const exclude = node => { excluded.add(node.id); for (const child of node.children) if (typeof child !== 'string') exclude(child); };
                if (source) exclude(source);
                return [{ id: '', label: 'Koreň layoutu' }, ...this.rows(key).filter(row => !excluded.has(row.id) && this.acceptsChildren(this.find(state, row.id)))];
            },
            movePositions(key) {
                const state = this.drafts[key], move = state?.move;
                const nodes = move?.targetId ? this.find(state, move.targetId)?.children || [] : state?.form.document.nodes || [];
                const labels = new Map(this.rows(key).map(row => [row.id, row.label]));
                return nodes.filter(node => typeof node !== 'string' && node.id !== move?.nodeId).map(node => ({ id: node.id, label: 'Pred: ' + labels.get(node.id) }));
            },
            beginMove(key) {
                const state = this.drafts[key], location = this.locate(state, state?.selectedId);
                if (!state?.loaded || state.loading || state.saving || !location) return;
                state.move = { nodeId: location.node.id, targetId: location.parentId, beforeId: location.siblings.slice(location.index + 1).find(node => typeof node !== 'string')?.id || '', error: '' };
            },
            structureAllowed(document) {
                let count = 0;
                const walk = (nodes, depth = 0) => nodes.every(node => depth <= 48 && ++count <= 5000 && (typeof node === 'string' || walk(node.children, depth + 1)));
                return walk(document.nodes);
            },
            applyMove(key) {
                const state = this.drafts[key], move = state?.move;
                if (!state?.loaded || state.loading || state.saving || !move) return;
                if (!this.moveTargets(key).some(target => target.id === move.targetId)) { move.error = 'Vyberte platnú cieľovú oblasť.'; return; }
                const document = clone(state.form.document), candidate = {form: {document}}, source = this.locate(candidate, move.nodeId);
                if (!source) { move.error = 'Presúvaný prvok už neexistuje.'; return; }
                const destination = move.targetId ? this.find(candidate, move.targetId).children : document.nodes;
                if (move.beforeId && !destination.some(node => typeof node !== 'string' && node.id === move.beforeId && node.id !== move.nodeId)) { move.error = 'Vyberte aktuálnu pozíciu.'; return; }
                source.siblings.splice(source.index, 1);
                const index = move.beforeId ? destination.findIndex(node => typeof node !== 'string' && node.id === move.beforeId) : destination.length;
                destination.splice(index, 0, source.node);
                if (!this.structureAllowed(document)) { move.error = 'Presun by prekročil limit vnorenia layoutu.'; return; }
                state.form.document = document; state.selectedId = move.nodeId; state.selectedIds = [move.nodeId]; state.move = null; this.changed(key);
            },
            duplicate(key) {
                const state = this.drafts[key], source = this.locate(state, state?.selectedId);
                if (!state?.loaded || state.loading || state.saving || !source) return;
                const copy = clone(source.node);
                const identify = node => { if (typeof node === 'string') return; node.id = crypto.randomUUID(); node.children.forEach(identify); };
                identify(copy);
                const document = clone(state.form.document), candidate = this.locate({form: {document}}, source.node.id);
                candidate.siblings.splice(candidate.index + 1, 0, copy);
                if (!this.structureAllowed(document)) { state.error = 'Duplikovanie by prekročilo limit obsahu layoutu.'; return; }
                state.form.document = document; state.selectedId = copy.id; state.selectedIds = [copy.id]; this.changed(key);
            },
            selectedNodes(key) { const state = this.drafts[key]; return (state?.selectedIds?.length ? state.selectedIds : state?.selectedId ? [state.selectedId] : []).map(id=>this.find(state,id)).filter(Boolean); },
            selected(key) { const state = this.drafts[key]; return this.find(state, state?.selectedId); },
            rows(key) {
                const state = this.drafts[key], rows = [];
                const walk = (nodes, depth = 0) => { for (const node of nodes) { if (typeof node === 'string') continue;
                    rows.push({ id: node.id, depth, label: node.attributes.editor_label || (node.type === 'cms-component' ? (this.catalog.components.find(c => c.id === node.attributes.component_id)?.name || 'Komponent') : node.type === 'p' ? 'Text' : node.type) }); walk(node.children, depth + 1); } };
                if (state) walk(state.form.document.nodes); return rows;
            },
            addContainer(key, inside = false) {
                const state = this.drafts[key]; if (!state?.loaded || state.loading || state.saving) return;
                const source = this.containers.find(c => c.id === state.componentId) || this.containers[0];
                if (!source) { state.error = 'V knižnici zatiaľ nie je dostupný Kontajner.'; return; }
                const parent = inside ? this.selected(key) : null;
                if (inside && parent?.type !== 'cms-component') return;
                const node = { id: crypto.randomUUID(), type: 'cms-component', attributes: { component_id: source.id, content_target: source.content_target, full_width: false }, children: [] };
                (parent ? parent.children : state.form.document.nodes).push(node); state.selectedId = node.id; state.selectedIds = [node.id]; this.changed(key);
            },
            addText(key) {
                const state = this.drafts[key], parent = this.selected(key);
                if (!state || state.saving || parent?.type !== 'cms-component') return;
                const node = { id: crypto.randomUUID(), type: 'p', attributes: {}, children: ['Text layoutu'] };
                parent.children.push(node); state.selectedId = node.id; state.selectedIds = [node.id]; this.changed(key);
            },
            text(key) { return this.selected(key)?.children.filter(child => typeof child === 'string').join('') || ''; },
            textEditable(key) { const node = this.selected(key); return !!node && !['cms-component','input','img','br','hr'].includes(node.type) && node.children.every(child=>typeof child==='string'); },
            setText(key, value) { const node = this.selected(key); if (!this.textEditable(key)) return; node.children = [value]; this.changed(key); },
            toggleWidth(key) { const state = this.drafts[key], node = this.selected(key); if (state?.saving || node?.type !== 'cms-component') return; node.attributes.full_width = !node.attributes.full_width; this.changed(key); },
            openComponent(key) {
                const node = this.selected(key);
                const component = this.catalog.components.find(item => item.id === node?.attributes.component_id);
                if (!component && node) { emit('project-editor-focused', {}); queueMicrotask(() => document.querySelector?.('[data-designer-node-editor]')?.focus()); }
                if (component) emit('add-new-tab', { title: component.name, mode: 'component', componentId: component.id, componentPath: component.item_path || 'cms/' + component.id + '.json' });
            },
            toggleHeight(key) {
                const state = this.drafts[key], node = this.selected(key);
                if (!state?.loaded || state.loading || state.saving || node?.type !== 'cms-component') return;
                if (node.attributes.full_height) delete node.attributes.full_height;
                else node.attributes.full_height = true;
                this.changed(key);
            },
            remove(key) {
                const state = this.drafts[key]; if (!state?.loaded || state.loading || state.saving) return;
                const ids = new Set(this.selectedNodes(key).map(node=>node.id)); if(!ids.size)return;
                const walk = nodes => nodes.filter(node=>typeof node==='string'||!ids.has(node.id)).map(node=>{if(typeof node!=='string')node.children=walk(node.children);return node;});
                const nodes=walk(state.form.document.nodes);state.form.document.nodes.splice(0,state.form.document.nodes.length,...nodes);state.selectedId=null;state.selectedIds=[];this.changed(key);
            },
            async save(key) {
                const state = this.drafts[key]; if (!state?.loaded || state.loading || state.saving) return;
                if (!state.form.name.trim()) { state.error = 'Vyplňte názov layoutu.'; return; }
                state.saving = true; state.error = ''; state.notice = ''; clearTimeout(state.timer); state.sequence++;
                try {
                    const result = await this.request('/api/cms/layouts' + (state.id ? '/' + state.id : ''), { method: state.id ? 'PUT' : 'POST', body: JSON.stringify({ ...state.form, revision: state.revision }) });
                    this.apply(key, result.data); this.catalog = result.catalog; this.catalogLoaded = true; state.notice = 'Layout je uložený.';
                    emit('layout-document-saved', { key, document: result.data });
                    emit('layout-catalog-updated', { catalog: result.catalog });
                } catch (error) { state.error = error.message; }
                finally { state.saving = false; }
            },
            discard(key) { const state = this.drafts[key]; if (state) { clearTimeout(state.timer); state.sequence++; delete this.drafts[key]; } },
        });
        Alpine.store('layoutEditor', window.waCreateDesignerStore());
        Alpine.data('waLayoutForm', (key, tab) => ({
            key, messageHandler: null,
            get store() { return this.$store.layoutEditor; },
            get draft() { return this.store.ensure(key, tab); },
            init() {
                this.messageHandler = event => {
                    if (event.source !== this.$refs.preview?.contentWindow || event.origin !== 'null') return;
                    if (window.waDismissSidebarFromPreview?.(event.data, this.draft.previewToken)) return;
                    if (event.data?.type === 'wa-layout-action') this.store.previewAction(key, event.data, this.$refs.preview);
                    else this.store.previewSelected(key, event.data);
                };
                window.addEventListener('message', this.messageHandler);
                this.$watch('draft.selectedId', () => this.syncSelection());
                this.$watch('draft.selectedIds', () => this.syncSelection());
                this.$watch('draft.move', move => {
                    if (move) this.$nextTick(() => window.waFocusSelect?.(document.getElementById('layout-object-move-modal')?.querySelector('select')));
                });
            },
            syncSelection() {
                this.$refs.preview?.contentWindow?.postMessage({ type: 'wa-layout-selection', token: this.draft.previewToken, nodeId: this.draft.selectedId, nodeIds: [...(this.draft.selectedIds || [])] }, '*');
            },
            destroy() { window.removeEventListener('message', this.messageHandler); },
        }));
        Alpine.data('waLayoutProperties', () => ({ get store() { return this.$store.layoutEditor; }, get draft() { return this.store.current; }, get node() { return this.store.selected(this.store.activeKey); } }));
        window.addEventListener('component-document-saved', () => {
            const store = Alpine.store('layoutEditor');
            store.loadCatalog();
            for (const [key, state] of Object.entries(store.drafts)) {
                if (state.loaded && !state.loading && !state.saving) {
                    clearTimeout(state.timer);
                    store.preview(key, ++state.sequence);
                }
            }
        });
    });
})();
