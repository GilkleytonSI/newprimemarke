/* PrimeMarke — tradução automática dos elementos da página pública.
   As traduções existentes são locais. Conteúdo novo pode usar a API nativa
   do navegador ou o provedor opcional do servidor; nunca traduzimos input values. */
(() => {
    'use strict';
    const scriptUrl = document.currentScript.src;
    const dictionaryUrl = new URL('../i18n/en.json', scriptUrl);
    const storageKey = 'primemarke_lang';
    const cacheKey = 'primemarke_auto_en_v1';
    const automaticServer = document.querySelector('meta[name="pm-auto-translation"]')?.content === 'google';
    const normalize = value => String(value ?? '').replace(/\s+/g, ' ').trim();
    const read = key => { try { return localStorage.getItem(key); } catch { return null; } };
    const write = (key, value) => { try { localStorage.setItem(key, value); } catch {} };
    const has = (obj, key) => Object.prototype.hasOwnProperty.call(obj, key);
    const dictionary = Object.create(null);
    const automatic = Object.create(null);
    try {
        const cache = JSON.parse(read(cacheKey) || '{}');
        Object.entries(cache).filter(([k, v]) => typeof v === 'string' && k.length <= 4000).forEach(([k, v]) => automatic[k] = v);
    } catch {}
    let language = read(storageKey) === 'en' ? 'en' : 'pt';
    let nativeTranslator = null, observer = null, pending = false, timer, statusTimer, version = 0;
    const slots = new WeakMap();
    const attempted = new Set();
    const excludes = 'script,style,noscript,template,textarea,[translate="no"],[data-no-translate],.swiper-notification,.swiper-pagination,.counter,#typing-text,#mobile-menu-btn';
    const attrs = ['title','aria-label','placeholder','alt','data-title','data-type','data-desc'];
    const needsTranslation = value => {
        const key = normalize(value);
        return /\p{L}/u.test(key) && !/^(?:https?:\/\/|www\.|[^\s@]+@[^\s@]+\.[^\s@]+$)/i.test(key) && key.length <= 4000;
    };
    const translated = (value, lang = language) => {
        const key = normalize(value);
        if (lang !== 'en') return String(value);
        if (has(dictionary, key)) return dictionary[key];
        if (has(automatic, key)) return automatic[key];
        return String(value);
    };
    const isExcluded = node => !!node?.closest(excludes);
    const isProjectTitle = (element, attr) => attr === 'data-title' && element.classList.contains('portfolio-item');
    function status(message, dismiss = false) {
        let element = document.getElementById('pm-translation-status');
        if (!element) {
            element = document.createElement('div');
            element.id = 'pm-translation-status';
            element.className = 'pm-translation-status';
            element.setAttribute('role', 'status');
            element.setAttribute('translate', 'no');
            document.body.append(element);
        }
        clearTimeout(statusTimer);
        element.textContent = message;
        element.hidden = !message;
        if (dismiss) statusTimer = setTimeout(() => { element.hidden = true; }, 6500);
    }
    function slot(owner, name, get, set) {
        let own = slots.get(owner);
        if (!own) slots.set(owner, own = Object.create(null));
        const current = get();
        if (typeof current !== 'string') return null;
        let item = own[name];
        if (!item || current !== item.applied) {
            item = own[name] = {source:current, applied:current};
        }
        return {item, set};
    }
    function discover() {
        const result = [];
        const walker = document.createTreeWalker(document.documentElement, NodeFilter.SHOW_TEXT, {
            acceptNode(node) { return isExcluded(node.parentElement) || !needsTranslation(node.nodeValue) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT; }
        });
        let node;
        while ((node = walker.nextNode())) {
            const current = node;
            const value = slot(current, 'text', () => current.nodeValue, v => { current.nodeValue = v; });
            if (value) result.push(value);
        }
        const selector = attrs.map(a => '['+a+']').join(',') + ',meta[name="description"],meta[property="og:title"],meta[property="og:description"]';
        document.querySelectorAll(selector).forEach(el => {
            if (isExcluded(el)) return;
            const keys = el.tagName === 'META' ? ['content'] : attrs;
            keys.forEach(attr => {
                if (!el.hasAttribute(attr) || isProjectTitle(el, attr) || !needsTranslation(el.getAttribute(attr))) return;
                const entry = slot(el, attr, () => el.getAttribute(attr), value => el.setAttribute(attr, value));
                if (entry) {
                    result.push(entry);
                    if (attr === 'data-title' && el.classList.contains('blog-post')) el.dataset.searchOriginal = normalize(entry.item.source);
                }
            });
        });
        return result;
    }
    function observe() {
        if (!observer) return;
        observer.observe(document.documentElement, {subtree:true, childList:true, characterData:true, attributes:true, attributeFilter:[...attrs, 'content']});
    }
    function render() {
        observer?.disconnect();
        const entries = discover(), unknown = new Set();
        for (const {item,set} of entries) {
            const key = normalize(item.source);
            if (!needsTranslation(key)) continue;
            const found = has(dictionary,key) || has(automatic,key);
            // Preserve spaces around inline icons/spans and do not replace the element itself.
            const value = language === 'en' && found ?
                item.source.match(/^\s*/)[0] + translated(key,'en') + item.source.match(/\s*$/)[0] : item.source;
            if (item.applied !== value) set(value);
            item.applied = value;
            if (language === 'en' && !found) unknown.add(key);
        }
        document.documentElement.lang = language === 'en' ? 'en' : 'pt-BR';
        document.querySelectorAll('.lang-btn[data-lang]').forEach(button => {
            const active = button.dataset.lang === language;
            button.setAttribute('aria-pressed', String(active));
            button.classList.toggle('border-primary',active);
            button.classList.toggle('border-transparent',!active);
            button.classList.toggle('opacity-50',!active);
            button.classList.toggle('grayscale',!active);
        });
        observe();
        // Dependent elements (modal, blog search, share buttons and hero) update together.
        document.dispatchEvent(new CustomEvent('pm:languagechange', {detail:{language}}));
        return [...unknown];
    }
    const dictionaryReady = fetch(dictionaryUrl, {credentials:'same-origin'})
        .then(response => { if (!response.ok) throw Error('dictionary'); return response.json(); })
        .then(data => { Object.entries(data).forEach(([k,v]) => { if(typeof v === 'string') dictionary[k] = v; }); })
        .catch(() => { /* Original PT remains usable if the local file is missing. */ });
    const saveCache = () => write(cacheKey, JSON.stringify(Object.fromEntries(Object.entries(automatic).slice(-450))));
    async function serverTranslate() {
        const url = new URL(location.href);
        url.hash = '';
        url.searchParams.set('pm_translation','1');
        const response = await fetch(url, {credentials:'same-origin', cache:'no-store'});
        if (!response.ok) throw Error('server translation unavailable');
        const data = await response.json();
        if (!data || typeof data.translations !== 'object' || !data.translations) throw Error('invalid translation');
        for (const [key,value] of Object.entries(data.translations)) if (typeof value === 'string') automatic[key] = value;
    }
    async function nativeTranslate(unknown, userGesture) {
        if (!('Translator' in window)) return false;
        const options = {sourceLanguage:'pt',targetLanguage:'en'};
        if (!nativeTranslator) {
            const availability = await Translator.availability(options);
            if (availability === 'unavailable') return false;
            // Download requires a real user activation; when already installed, page navigation can reuse it.
            if (availability !== 'available' && !userGesture) return false;
            nativeTranslator = await Translator.create(options);
        }
        for (const source of unknown.slice(0,100)) {
            if (language !== 'en') break;
            if (!has(dictionary,source) && !has(automatic,source)) {
                const value = await nativeTranslator.translate(source);
                if (typeof value === 'string' && value.trim()) automatic[source] = value;
            }
        }
        return true;
    }
    async function apply(userGesture = false) {
        const revision = ++version;
        await dictionaryReady;
        if (revision !== version) return;
        let unknown = render();
        if (language !== 'en') { status(''); return; }
        if (userGesture) attempted.clear();
        unknown = unknown.filter(key => !attempted.has(key));
        if (!unknown.length || pending) return;
        unknown.forEach(key => attempted.add(key));
        pending = true;
        status('Translating new content…');
        try {
            if (automaticServer) {
                try { await serverTranslate(); } catch { /* The native provider can still be used. */ }
            }
            unknown = unknown.filter(key => !has(dictionary,key) && !has(automatic,key));
            if (unknown.length && language === 'en') await nativeTranslate(unknown,userGesture);
            saveCache();
        } catch { /* Graceful fallback: keep original content. */ }
        finally {
            pending = false;
            const missing = render();
            if (language === 'en' && missing.length) status('Some new content could not be translated on this browser.',true);
            else status('');
        }
    }
    const setLanguage = (value, userGesture = false) => {
        language = value === 'en' ? 'en' : 'pt';
        if (language === 'pt') attempted.clear();
        write(storageKey, language);
        return apply(userGesture);
    };
    window.PMTranslation = {get language(){return language;}, text:translated, setLanguage};
    function init() {
        document.querySelectorAll('.lang-btn[data-lang]').forEach(btn => btn.addEventListener('click', () => setLanguage(btn.dataset.lang,true)));
        observer = new MutationObserver(records => {
            const meaningful = records.some(record => {
                const target = record.target.nodeType === Node.ELEMENT_NODE ? record.target : record.target.parentElement;
                if (isExcluded(target)) return false;
                if (record.type === 'characterData') return needsTranslation(record.target.nodeValue);
                if (record.type === 'attributes') return record.attributeName !== 'aria-label' || !target.matches('.swiper-pagination *');
                return [...record.addedNodes].some(node => node.nodeType === Node.TEXT_NODE ? needsTranslation(node.nodeValue) : node.nodeType === Node.ELEMENT_NODE && !isExcluded(node));
            });
            if (meaningful) { clearTimeout(timer); timer = setTimeout(() => { if (!pending) apply(); },100); }
        });
        apply();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',init,{once:true});
    else init();
})();
