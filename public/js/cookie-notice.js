(() => {
    'use strict';

    // This is an acknowledgement, not consent to optional processing.
    const key = 'wa_cookie_notice';
    const version = 1;
    const lifetime = 180 * 24 * 60 * 60 * 1000;
    const notice = document.querySelector('[data-wa-cookie-notice]');
    if (!notice) return;

    const root = document.documentElement;
    const footer = document.querySelector('.wa-cookie-footer');
    const storageMessage = notice.querySelector('[data-wa-cookie-storage]');
    let opener = null;
    let acknowledged = false;

    function read() {
        try {
            let value;
            const stored = localStorage.getItem(key);
            try { value = JSON.parse(stored); } catch { return false; }
            return value?.version === version && Number.isSafeInteger(value.acknowledgedAt)
                && value.acknowledgedAt <= Date.now() && Date.now() - value.acknowledgedAt < lifetime;
        } catch {
            storageMessage.hidden = false;
            return false;
        }
    }

    function measure() {
        root.style.setProperty('--wa-cookie-space', notice.hidden ? '0px' : `${notice.offsetHeight}px`);
        if (footer) root.style.setProperty('--wa-cookie-footer-space', `${footer.offsetHeight}px`);
    }

    function show(visible) {
        notice.hidden = !visible;
        notice.querySelector('[data-wa-cookie-reset]').hidden = !acknowledged;
        measure();
    }

    function restoreFocus() {
        if (opener?.isConnected) opener.focus({preventScroll: true});
        else document.querySelector('[data-wa-cookie-settings]')?.focus({preventScroll: true});
    }

    notice.querySelector('[data-wa-cookie-ack]').addEventListener('click', () => {
        acknowledged = true;
        try {
            localStorage.setItem(key, JSON.stringify({version, acknowledgedAt: Date.now()}));
        } catch {
            storageMessage.hidden = false;
        }
        show(false);
        restoreFocus();
    });

    notice.querySelector('[data-wa-cookie-reset]').addEventListener('click', () => {
        try {
            localStorage.removeItem(key);
        } catch {
            storageMessage.hidden = false;
        }
        acknowledged = false;
        show(true);
        document.getElementById('wa-cookie-title').focus({preventScroll: true});
    });

    document.querySelectorAll('[data-wa-cookie-settings]').forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            opener = link;
            show(true);
            document.getElementById('wa-cookie-title').focus({preventScroll: true});
        });
    });

    notice.addEventListener('keydown', event => {
        if (event.key === 'Escape' && acknowledged) {
            show(false);
            restoreFocus();
        }
    });

    window.addEventListener('storage', event => {
        if (event.key !== key && event.key !== null) return;
        const hadFocus = notice.contains(document.activeElement);
        acknowledged = read();
        show(!acknowledged);
        if (hadFocus && acknowledged) restoreFocus();
    });

    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(measure);
        observer.observe(notice);
        if (footer) observer.observe(footer);
    }
    window.addEventListener('resize', measure);

    acknowledged = read();
    show(!acknowledged);
})();
