(() => {
    'use strict';
    window.waFocusSelect = element => {
        const widget = element && window.jQuery(element);
        if (widget?.data('select2')) widget.next('.select2').find('.select2-selection').trigger('focus');
        else element?.focus();
    };
    window.waSelect2TypeSearch = event => {
        if(event.ctrlKey||event.metaKey||event.altKey||event.isComposing||event.key?.length!==1||event.key===' '||event.target.matches?.('input,textarea,[contenteditable="true"]'))return;
        const container=event.target.closest?.('.select2-container');
        const element=container?.previousElementSibling;
        if(!element||element.tagName!=='SELECT'||element.matches(':disabled'))return;
        const widget=window.jQuery(element),instance=widget.data('select2');if(!instance||instance.isOpen())return;
        event.preventDefault();event.stopPropagation();widget.select2('open');
        const search=instance.dropdown.$search||instance.selection.$search;if(search)search.val(event.key).trigger('input').trigger('focus');
    };
    document.addEventListener('keydown',window.waSelect2TypeSearch,true);
    document.addEventListener('alpine:init', () => {
        Alpine.directive('wa-select2', (element, {expression}, {evaluate, effect, cleanup}) => {
            let widget, observer, stopped = false;
            const sync = () => {
                const value = expression ? evaluate(expression) : element.value;
                if (widget) widget.val(value ?? '').trigger('change.select2');
            };
            queueMicrotask(() => {
                if (stopped) return;
                widget = window.jQuery(element);
                widget.select2({width:'100%', dropdownParent:window.jQuery(element.closest('[role="dialog"]') || document.body), minimumResultsForSearch:0, language:{noResults:()=> 'Žiadne položky'}});
                let emitting = false;
                widget.on('select2:opening.waDesigner', event => { if(element.matches(':disabled')) event.preventDefault(); });
                widget.on('change.waDesigner', () => {
                    if(emitting)return;
                    if(element.matches(':disabled')){sync();return;}
                    emitting=true;try{element.dispatchEvent(new Event('change',{bubbles:true}));}finally{emitting=false;}
                });
                effect(sync);
                observer = new MutationObserver(sync); observer.observe(element, {childList:true, subtree:true});
            });
            cleanup(() => {stopped=true; observer?.disconnect(); if (widget?.data('select2')) {widget.next('.select2').find('.select2-selection').off('.waDesigner'); widget.off('.waDesigner').select2('destroy');}});
        });
    });
})();
