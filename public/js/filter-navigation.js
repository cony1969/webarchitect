(() => {
    const doc = globalThis.document;
    const installed = Symbol.for('cony.filter-navigation');
    if (!doc || doc[installed]) return;
    doc[installed] = true;

    const sectionSelector = '[data-filter-section]';
    const tabSelector = '[role="tab"], [data-filter-tab], [data-bs-toggle="tab"], [data-toggle="tab"], .nav-tabs .nav-link, .sort-link, .filter-tab, .month-filter-tab, .month-filter-year, .k-segment button, .k-tabs button, [data-filter]';
    const visible = element => {
        if (!element || element.matches(':disabled, [aria-disabled="true"]')
            || element.closest('[hidden], [inert], [aria-hidden="true"]')) return false;
        const style = getComputedStyle(element);
        return !['hidden', 'collapse'].includes(style.visibility) && style.display !== 'none' && element.getClientRects().length > 0;
    };
    const modalOpen = () => [...doc.querySelectorAll('.modal.show, [aria-modal="true"]')].some(visible);
    const controls = section => [...new Set([...section.querySelectorAll('[role="tab"], [data-filter-tab], button, a[href], input:not([type="hidden"]), select, textarea, [data-filter]')]
        .filter(element => element.closest(sectionSelector) === section
            && !element.matches(':disabled, [aria-disabled="true"], .select2-search__field, .filter-tabs-scroll-indicator, .month-scroll-indicator')
            && !element.closest('.select2-selection, [data-filter-navigation-skip]')
            && (!element.closest('[role="tab"]') || element.closest('[role="tab"]') === element))
        .map(element => element.matches('select.select2-hidden-accessible')
            ? element.nextElementSibling?.querySelector('.select2-selection') : element)
        .filter(visible))];
    const focus = (control, activate = false) => {
        const section = control.closest(sectionSelector);
        const sectionIndex = [...doc.querySelectorAll(sectionSelector)].indexOf(section);
        const controlIndex = section ? controls(section).indexOf(control) : -1;
        if (!control.matches('a, button, input, select, textarea, [tabindex]')) control.tabIndex = -1;
        if (activate && control.matches(tabSelector)
            && !control.matches('a[href]:not([data-bs-toggle="tab"]):not([data-toggle="tab"])')
            && !control.matches('.active, .is-active, .filter-active, [aria-selected="true"], [aria-pressed="true"], [data-filter-active="true"]')) control.click();
        const restoreFocus = () => {
            if (modalOpen()) return;
            const currentSection = section?.isConnected ? section : doc.querySelectorAll(sectionSelector)[sectionIndex];
            const current = control.isConnected ? control : currentSection && controls(currentSection)[controlIndex];
            if (!current || !visible(current)) return;
            if (!current.matches('a, button, input, select, textarea, [tabindex]')) current.tabIndex = -1;
            current.focus();
            current.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        };
        restoreFocus();
        if (activate) queueMicrotask(restoreFocus);
    };
    const closeSelect = target => {
        const selection = target.closest('.select2-container')?.querySelector('.select2-selection');
        for (const input of doc.querySelectorAll('.select2-container--open .select2-search__field, .select2-container--open .select2-selection')) {
            input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', code: 'Escape', keyCode: 27, which: 27, bubbles: true, cancelable: true }));
        }
        return selection || target;
    };

    doc.addEventListener('keydown', event => {
        if (event.defaultPrevented || event.isComposing || modalOpen()) return;
        if (event.metaKey && event.shiftKey && !event.ctrlKey && !event.altKey
            && (event.code === 'KeyE' || event.key.toLowerCase() === 'e')) {
            if (event.repeat) return;
            const sections = [...doc.querySelectorAll(sectionSelector)].filter(visible);
            const anchor = event.target;
            const section = sections.find(section => section.contains(anchor))
                || sections.find(section => controls(section).length);
            if (!section) return;
            const items = controls(section);
            const control = items.find(item => item.matches(tabSelector)
                && item.matches('.active, .is-active, .filter-active, [aria-selected="true"], [aria-pressed="true"], [data-filter-active="true"]')) || items[0];
            if (!control) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            closeSelect(anchor);
            focus(control);
            return;
        }
        if (!['ArrowLeft', 'ArrowRight'].includes(event.key) || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
        const section = event.target.closest(sectionSelector);
        if (!section || !visible(section) || event.target.closest('.select2-container--open')
            || doc.querySelector('.flatpickr-calendar.open')) return;
        if (event.target.matches('input, textarea, [contenteditable="true"]')) {
            const input = event.target;
            if (typeof input.selectionStart !== 'number' || input.selectionStart !== input.selectionEnd
                || (event.key === 'ArrowLeft' && input.selectionStart > 0)
                || (event.key === 'ArrowRight' && input.selectionEnd < input.value.length)) return;
        }
        const items = controls(section);
        const index = items.findIndex(item => item === event.target || item.contains(event.target));
        if (index < 0 || items.length < 2) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        focus(items[(index + (event.key === 'ArrowRight' ? 1 : -1) + items.length) % items.length], true);
    }, true);
})();
