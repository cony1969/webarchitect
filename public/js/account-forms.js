(() => {
    'use strict';
    const formFor = event => event.detail?.elt?.closest?.('[data-wa-account-form]');
    const showError = (form, message) => {
        const feedback = form?.querySelector('[data-wa-form-feedback]');
        if (!feedback) return;
        feedback.textContent = message;
        feedback.hidden = false;
    };
    document.addEventListener('htmx:beforeRequest', event => {
        const feedback = formFor(event)?.querySelector('[data-wa-form-feedback]');
        if (feedback) feedback.hidden = true;
    });
    document.addEventListener('htmx:responseError', event => {
        const status = event.detail?.xhr?.status;
        showError(formFor(event), status === 419
            ? 'Platnosť formulára vypršala. Obnovte stránku a skúste to znova.'
            : 'Formulár sa nepodarilo odoslať. Skúste to znova.');
    });
    for (const name of ['htmx:sendError', 'htmx:timeout']) {
        document.addEventListener(name, event => showError(formFor(event), 'Spojenie so serverom zlyhalo. Skontrolujte pripojenie a skúste to znova.'));
    }
    document.addEventListener('htmx:afterSettle', event => {
        const container = event.detail?.target;
        container?.querySelector?.('[data-wa-account-form] [aria-invalid="true"]')?.focus();
    });
})();
