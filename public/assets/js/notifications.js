(() => {
    'use strict';
    const bells = Array.from(document.querySelectorAll('[data-pm-notification-count]'));
    if (!bells.length) return;
    let loading = false;
    const update = async () => {
        if (loading || document.hidden) return;
        loading = true;
        try {
            const response = await fetch(bells[0].dataset.pmNotificationCount, {
                credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' }
            });
            if (!response.ok) return;
            const data = await response.json();
            if (!Number.isSafeInteger(data.unread) || data.unread < 0) return;
            bells.forEach((bell) => {
                const count = bell.querySelector('[data-pm-count]');
                if (count) {
                    count.textContent = data.unread > 99 ? '99+' : String(data.unread);
                    count.hidden = data.unread === 0;
                }
                bell.setAttribute('aria-label', 'Notificações: ' + data.unread + ' não lidas');
            });
        } catch (_) { /* Notification failures must not block the original module. */ }
        finally { loading = false; }
    };
    update();
    setInterval(update, 120000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) update(); });
})();
