(() => {
    'use strict';

    const key = 'webarchitect_cookie_notice';
    // Change only when the purposes or technologies described by the notice change.
    const version = 1;
    const notice = document.querySelector('[data-cookie-notice]');
    if (!notice) return;

    const footer = document.querySelector('[data-cookie-footer]');
    const title = notice.querySelector('h2');
    let opener = null;

    // Profile pages can also open inside a workspace iframe. Use its single notice.
    try {
        if (window.parent !== window && window.parent.document.querySelector('[data-cookie-notice]')) {
            if (footer) footer.hidden = true;
            document.querySelectorAll('[data-cookie-settings]').forEach(link => {
                link.addEventListener('click', event => {
                    event.preventDefault();
                    window.parent.document.querySelector('[data-cookie-settings]')?.click();
                });
            });
            return;
        }
    } catch {
        // A page framed by another origin still manages its own notice.
    }

    function readAcknowledgement() {
        try {
            const value = JSON.parse(localStorage.getItem(key));
            return value?.version === version && typeof value.acknowledgedAt === 'string'
                && Number.isFinite(Date.parse(value.acknowledgedAt));
        } catch {
            return false;
        }
    }

    function updateSpace() {
        const fixedFooter = footer && getComputedStyle(footer).position === 'fixed';
        document.documentElement.style.setProperty('--wa-cookie-footer-space', fixedFooter ? `${footer.offsetHeight}px` : '0px');
        document.documentElement.style.setProperty('--wa-cookie-notice-space', notice.hidden ? '0px' : `${notice.offsetHeight}px`);
    }

    function showNotice(visible) {
        notice.hidden = !visible;
        updateSpace();
    }

    document.querySelectorAll('[data-cookie-settings]').forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            opener = link;
            showNotice(true);
            title.focus({preventScroll: true});
        });
    });

    notice.querySelector('[data-cookie-acknowledge]').addEventListener('click', () => {
        let saved = true;
        try {
            localStorage.setItem(key, JSON.stringify({version, acknowledgedAt: new Date().toISOString()}));
        } catch {
            saved = false;
        }
        document.querySelectorAll('[data-cookie-storage-status]').forEach(status => { status.hidden = saved; });
        const focusWasInNotice = notice.contains(document.activeElement);
        showNotice(false);
        if (focusWasInNotice) (opener?.isConnected ? opener : footer?.querySelector('[data-cookie-settings]'))?.focus({preventScroll: true});
    });

    window.addEventListener('storage', event => {
        if (event.key !== key && event.key !== null) return;
        const focusWasInNotice = notice.contains(document.activeElement);
        showNotice(!readAcknowledgement());
        if (notice.hidden && focusWasInNotice) footer?.querySelector('[data-cookie-settings]')?.focus({preventScroll: true});
    });

    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(updateSpace);
        observer.observe(notice);
        if (footer) observer.observe(footer);
    }
    window.addEventListener('resize', updateSpace);
    window.addEventListener('pageshow', () => showNotice(!readAcknowledgement()));
    showNotice(!readAcknowledgement());
})();
