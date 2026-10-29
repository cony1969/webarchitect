(() => {
    'use strict';
    const clone = value => JSON.parse(JSON.stringify(value));
    const empty = () => ({ schema_version: 1, nodes: [], css: '', js: '' });
    const emit = (name, detail) => window.dispatchEvent(new CustomEvent(name, { detail }));
    // The sandbox runs only this editor bridge; component JavaScript stays disabled.
    window.waLayoutPreviewScript = `(() => {
        const token = document.body.dataset.waPreviewToken;
        const select = nodeId => {
            for (const container of document.querySelectorAll('.wa-preview-selectable')) {
                const selected = container.dataset.waLayoutNode === nodeId;
                container.classList.toggle('wa-preview-selected', selected);
                const caption = [...container.children].find(child => child.classList.contains('wa-preview-caption'));
                const label = caption?.tagName === 'BUTTON' ? caption : caption?.querySelector?.('.wa-preview-caption-label');
                label?.setAttribute('aria-pressed', String(selected));
            }
        };
        document.addEventListener('click', event => {
            const caption = event.target.closest('button[data-wa-select-node]');
            const object = caption ? null : event.target.closest('.wa-preview-selectable[data-wa-layout-node]');
            if (!caption && !object) return;
            event.preventDefault(); event.stopPropagation();
            const action = caption?.dataset.waLayoutAction;
            parent.postMessage({ type: action ? 'wa-layout-action' : 'wa-layout-select', token, nodeId: caption ? caption.dataset.waSelectNode : object.dataset.waLayoutNode, ...(action ? { action } : {}) }, '*');
        }, true);
        window.addEventListener('message', event => {
            if (event.source === parent && event.data?.type === 'wa-layout-selection' && event.data.token === token) select(event.data.nodeId);
        });
        select(document.body.dataset.waSelectedNode);
    })();`;
    document.addEventListener('alpine:init', () => {
        Alpine.store('layoutEditor', {
            drafts: {}, activeKey: null, catalog: { layouts: [], components: [] }, catalogLoaded: false, catalogPending: null, catalogError: '',
            get containers() { return this.catalog.components.filter(component => component.is_container !== false); },
            get current() { return this.activeKey ? this.drafts[this.activeKey] || null : null; },
            ensure(key, tab = {}) {
                if (!this.drafts[key]) this.drafts[key] = { id: tab.layoutId || null, form: { name: tab.title || 'Nový layout', document: empty() }, revision: 1,
                    baseline: '', loaded: !tab.layoutId, loading: false, saving: false, shared: false, error: '', notice: '', previewError: '', preview: '',
                    previewToken: crypto.randomUUID(), selectedId: null, componentId: '', sequence: 0, timer: null, reloadOpen: false, move: null };
                const state = this.drafts[key];
                if (!state.baseline) state.baseline = JSON.stringify(state.form);
                if (!state.preview) state.preview = window.waComponentPreview({ objects: [], css: '', js: '' }, { nestedContainers: true, selectionToken: state.previewToken, selectedId: state.selectedId });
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
                // Reopen older saved cards that only stored a title.
                if (!tab.layoutNew && !this.dirty(key) && (!state.loaded || !state.id)) {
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
                state.preview = window.waComponentPreview(data.preview, { nestedContainers: true, selectionToken: state.previewToken, selectedId: state.selectedId });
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
                    state.preview = window.waComponentPreview(result.data.preview, { nestedContainers: true, selectionToken: state.previewToken, selectedId: state.selectedId }); state.previewError = '';
                } catch (error) { if (this.drafts[key] === state && state.sequence === sequence) state.previewError = error.message; }
            },
            find(state, id) {
                const walk = nodes => { for (const node of nodes) { if (typeof node === 'string') continue; if (node.id === id) return node; const found = walk(node.children); if (found) return found; } return null; };
                return state ? walk(state.form.document.nodes) : null;
            },
            select(key, id) {
                const state = this.drafts[key];
                if (!state || key !== this.activeKey || state.loading || state.saving || !this.find(state, id)) return false;
                state.selectedId = id;
                emit('project-editor-focused', {});
                return true;
            },
            previewSelected(key, message) {
                const state = this.drafts[key];
                if (!state || message?.type !== 'wa-layout-select' || message.token !== state.previewToken || typeof message.nodeId !== 'string') return false;
                return this.select(key, message.nodeId);
            },
            previewAction(key, message) {
                const state = this.drafts[key];
                if (!state?.loaded || state.loading || state.saving || message?.type !== 'wa-layout-action' || message.token !== state.previewToken
                    || !['edit', 'move', 'duplicate', 'remove'].includes(message.action) || !this.select(key, message.nodeId)) return false;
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
                state.form.document = document; state.selectedId = move.nodeId; state.move = null; this.changed(key);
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
                state.form.document = document; state.selectedId = copy.id; this.changed(key);
            },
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
                (parent ? parent.children : state.form.document.nodes).push(node); state.selectedId = node.id; this.changed(key);
            },
            addText(key) {
                const state = this.drafts[key], parent = this.selected(key);
                if (!state || state.saving || parent?.type !== 'cms-component') return;
                const node = { id: crypto.randomUUID(), type: 'p', attributes: {}, children: ['Text layoutu'] };
                parent.children.push(node); state.selectedId = node.id; this.changed(key);
            },
            text(key) { return this.selected(key)?.children.filter(child => typeof child === 'string').join('') || ''; },
            setText(key, value) { const node = this.selected(key); if (node?.type !== 'p') return; node.children = [value]; this.changed(key); },
            toggleWidth(key) { const state = this.drafts[key], node = this.selected(key); if (state?.saving || node?.type !== 'cms-component') return; node.attributes.full_width = !node.attributes.full_width; this.changed(key); },
            openComponent(key) {
                const node = this.selected(key);
                const component = this.catalog.components.find(item => item.id === node?.attributes.component_id);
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
                const state = this.drafts[key]; if (!state || state.saving) return;
                const id = state.selectedId;
                const walk = nodes => { const index = nodes.findIndex(n => typeof n !== 'string' && n.id === id); if (index >= 0) { nodes.splice(index, 1); return true; } return nodes.some(node => typeof node !== 'string' && walk(node.children)); };
                walk(state.form.document.nodes); state.selectedId = null; this.changed(key);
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
        Alpine.data('waLayoutForm', (key, tab) => ({
            key, messageHandler: null,
            get store() { return this.$store.layoutEditor; },
            get draft() { return this.store.ensure(key, tab); },
            init() {
                this.messageHandler = event => {
                    if (event.source !== this.$refs.preview?.contentWindow || event.origin !== 'null') return;
                    if (event.data?.type === 'wa-layout-action') this.store.previewAction(key, event.data);
                    else this.store.previewSelected(key, event.data);
                };
                window.addEventListener('message', this.messageHandler);
                this.$watch('draft.selectedId', () => this.syncSelection());
                this.$watch('draft.move', move => {
                    if (move) this.$nextTick(() => document.getElementById('layout-object-move-modal')?.querySelector('select')?.focus());
                });
            },
            syncSelection() {
                this.$refs.preview?.contentWindow?.postMessage({ type: 'wa-layout-selection', token: this.draft.previewToken, nodeId: this.draft.selectedId }, '*');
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
