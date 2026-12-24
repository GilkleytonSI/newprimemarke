/* PrimeMarke — comportamento comum das páginas públicas. */
(() => {
    'use strict';
    const init = () => {
        const trigger = document.getElementById('mobile-menu-btn');
        const menu = document.getElementById('mobile-menu');
        const icon = document.getElementById('mobile-menu-icon');
        const translate = value => window.PMTranslation?.text(value) ?? value;
        if (trigger && menu && icon) {
            const setOpen = open => {
                menu.classList.toggle('hidden', !open);
                icon.classList.toggle('fa-bars', !open);
                icon.classList.toggle('fa-xmark', open);
                trigger.setAttribute('aria-expanded', String(open));
                trigger.setAttribute('aria-label', translate(open ? 'Fechar menu' : 'Abrir menu'));
            };
            trigger.addEventListener('click', () => setOpen(menu.classList.contains('hidden')));
            menu.querySelectorAll('a').forEach(link => link.addEventListener('click', () => setOpen(false)));
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && !menu.classList.contains('hidden')) { setOpen(false); trigger.focus(); }
            });
            const desktop = matchMedia('(min-width: 1280px)');
            desktop.addEventListener('change', event => { if (event.matches) setOpen(false); });
            document.addEventListener('pm:languagechange', () => setOpen(!menu.classList.contains('hidden')));
        }
        document.querySelectorAll('a[target="_blank"]').forEach(link => {
            const rel = new Set((link.getAttribute('rel') || '').split(/\s+/).filter(Boolean));
            rel.add('noopener'); rel.add('noreferrer');
            link.setAttribute('rel', [...rel].join(' '));
        });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once:true});
    else init();
})();
