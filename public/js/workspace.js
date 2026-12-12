(() => {
    const queues = new Map();
    window.workspaceNotice = message => {
        const status = document.getElementById('workspace-status');
        if (!status) return;
        status.querySelector('[data-status-message]').textContent = message;
        status.hidden = false;
    };
    window.workspaceSafeRoute = route => {
        if (!route) return null;
        try {
            const url = new URL(route, location.origin);
            return url.origin === location.origin && /^https?:$/.test(url.protocol) ? url.pathname + url.search + url.hash : null;
        } catch { return null; }
    };
    window.workspaceFetch = (url, options) => {
        const send = async () => {
            try {
                const response = await fetch(url, {...options, headers: {...options.headers, Accept: 'application/json'}});
                if (!response.ok) throw new Error();
                return response;
            } catch {
                window.workspaceNotice('Zmeny sa nepodarilo uložiť. Skontrolujte pripojenie a prihlásenie a skúste znova.');
                throw new Error('Uloženie zlyhalo');
            }
        };
        const next = (queues.get(url) || Promise.resolve()).catch(() => {}).then(send);
        queues.set(url, next);
        next.catch(() => {});
        return next;
    };
    window.workspaceListMethods = type => ({
        editingItem: null,
        search: '',
        visibleItems(items) {
            return items.filter(item => !item.deleted_at && String(item.name).toLocaleLowerCase().includes(this.search.toLocaleLowerCase()));
        },
        editItem(item, itemType = type) {
            if (!window.workspaceListSchemas[itemType].actions.includes('update')) return;
            this.editingItem = item;
            window.dispatchEvent(new CustomEvent('open-engine-modal', {detail: {
                title: 'Upraviť položku', value: item.name,
                field: window.workspaceListSchemas[itemType].fields[0],
                callback: type === 'layouts' ? 'layout-modal-submit' : 'project-modal-submit'
            }}));
        },
        deleteItem(item) {
            if (!window.workspaceListSchemas[type].actions.includes('soft-delete')) return;
            item.deleted_at = new Date().toISOString();
            this.saveToDb();
        }
    });
})();
