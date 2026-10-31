(() => {
    'use strict';
    // This is the only executable code in the isolated component preview.
    window.waComponentPreviewScript = String.raw`(() => {
        const token = document.body.dataset.waPreviewToken;
        const nodes = () => [...document.querySelectorAll('[data-wa-component-node]')];
        let selected = [];
        const select = ids => {
            selected = Array.isArray(ids) ? ids : ids ? [ids] : [];
            for (const node of nodes()) node.toggleAttribute('data-wa-component-selected', selected.includes(node.dataset.waComponentNode));
        };
        const pick = event => {
            event.preventDefault(); event.stopPropagation();
            const node = event.target.closest('[data-wa-component-node]');
            if (!node) return;
            const id = node.dataset.waComponentNode, additive = event.metaKey || event.ctrlKey;
            select(additive ? selected.includes(id) ? selected.filter(value=>value!==id) : [...selected,id] : [id]);
            parent.postMessage({ type: 'wa-component-select', token, nodeId: id, ...(additive ? {additive:true} : {}) }, '*');
        };
        document.addEventListener('pointerdown', pick, true);
        document.addEventListener('mousedown', event => { event.preventDefault(); event.stopPropagation(); }, true);
        for (const name of ['click', 'dblclick', 'submit', 'keydown', 'beforeinput', 'change', 'dragstart']) {
            document.addEventListener(name, event => { event.preventDefault(); event.stopPropagation(); }, true);
        }
        document.addEventListener('pointermove', event => {
            const target = event.target.closest('[data-wa-component-node]');
            for (const node of nodes()) node.toggleAttribute('data-wa-component-hover', node === target);
        }, true);
        document.addEventListener('pointerleave', () => { for (const node of nodes()) node.removeAttribute('data-wa-component-hover'); }, true);
        window.addEventListener('message', event => {
            if (event.source === parent && event.data?.type === 'wa-component-selection' && event.data.token === token) select(event.data.nodeIds || event.data.nodeId);
        });
        select(document.body.dataset.waSelectedNodes ? JSON.parse(document.body.dataset.waSelectedNodes) : document.body.dataset.waSelectedNode);
    })();`;
})();
