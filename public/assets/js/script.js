// ==========================================
// 2. INICIALIZAÇÃO E LÓGICA PRINCIPAL
// ==========================================

// Ocultar Loading Elegante quando a página carregar
window.addEventListener('load', () => {
    const loader = document.getElementById('loader');
    if(loader) {
        loader.style.opacity = '0';
        setTimeout(() => loader.style.display = 'none', 500);
    }
});

// Envolver tudo em DOMContentLoaded garante que o HTML já carregou
document.addEventListener("DOMContentLoaded", () => {
    
    // ------------------------------------------
    // Hero animado: sincronizado com o idioma central.
    let typingTimer, typingLanguage;
    const startTypingEffect = (language) => {
        const target = document.getElementById('typing-text');
        if (!target || typingLanguage === language) return;
        typingLanguage = language;
        clearTimeout(typingTimer);
        const parse = value => {try {const list=JSON.parse(value||'[]');return Array.isArray(list)?list.filter(v=>typeof v==='string'&&v.trim()):[];}catch{return [];}};
        const pt=parse(target.dataset.typingPt), en=parse(target.dataset.typingEn);
        const words=language==='en'&&en.length?en:pt;
        if(!words.length)return;
        target.textContent=words[0];
        if(matchMedia('(prefers-reduced-motion: reduce)').matches || words.length===1)return;
        let index=1;
        function next(){
            const word=Array.from(words[index%words.length]);let pos=0;target.textContent='';
            const type=()=>{pos++;target.textContent=word.slice(0,pos).join('');if(pos<word.length)typingTimer=setTimeout(type,45);else {index++;typingTimer=setTimeout(next,2200);}};
            type();
        }
        typingTimer=setTimeout(next,2200);
    };
    startTypingEffect(window.PMTranslation?.language || 'pt');
    document.addEventListener('pm:languagechange', event => startTypingEffect(event.detail.language));

    // ------------------------------------------
    // AOS ANIMATION E NAVBAR
    // ------------------------------------------
    window.AOS?.init({ once: true, offset: 100 });

    const navbar = document.getElementById('navbar');
    const backToTop = document.getElementById('backToTop');
    
    window.addEventListener('scroll', () => {
        if (window.scrollY > 50) {
            navbar.classList.add('glass', 'shadow-lg');
            backToTop.classList.remove('opacity-0', 'pointer-events-none');
        } else {
            navbar.classList.remove('glass', 'shadow-lg');
            backToTop.classList.add('opacity-0', 'pointer-events-none');
        }
    });

    if(backToTop) {
        backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }

    // ------------------------------------------
    // PARTICLES.JS (HERO)
    // ------------------------------------------
    if (window.particlesJS && document.getElementById('particles-js')) {
        particlesJS('particles-js', {
            particles: {
                number: { value: 50, density: { enable: true, value_area: 800 } },
                color: { value: "#3B82F6" },
                shape: { type: "circle" },
                opacity: { value: 0.3, random: true },
                size: { value: 3, random: true },
                line_linked: { enable: true, distance: 150, color: "#3B82F6", opacity: 0.2, width: 1 },
                move: { enable: true, speed: 2, direction: "none", random: false, straight: false, out_mode: "out", bounce: false }
            },
            interactivity: {
                detect_on: "canvas",
                events: { onhover: { enable: true, mode: "grab" }, onclick: { enable: true, mode: "push" }, resize: true },
                modes: { grab: { distance: 140, line_linked: { opacity: 0.5 } }, push: { particles_nb: 4 } }
            },
            retina_detect: true
        });
    }

    // ------------------------------------------
    // CONTADORES ANIMADOS
    // ------------------------------------------
    const counters = document.querySelectorAll('.counter');
    let counted = false;

    const animateCounters = () => {
        counters.forEach(counter => {
            const speed = 200; 
            const updateCount = () => {
                const target = +counter.getAttribute('data-target');
                const count = +counter.innerText;
                const inc = target / speed;
                
                if (count < target) {
                    counter.innerText = Math.ceil(count + inc);
                    setTimeout(updateCount, 15);
                } else {
                    counter.innerText = target;
                }
            };
            updateCount();
        });
    };

    window.addEventListener('scroll', () => {
        const counterElement = document.querySelector('.counter');
        if (counterElement) {
            const numSection = counterElement.offsetTop - window.innerHeight;
            if (window.scrollY > numSection && !counted) {
                animateCounters();
                counted = true;
            }
        }
    });

    // ------------------------------------------
    // SWIPER (DEPOIMENTOS)
    // ------------------------------------------
    if (window.Swiper && document.querySelector('.testimonialSwiper')) {
        new Swiper('.testimonialSwiper', {
            slidesPerView: 1,
            spaceBetween: 30,
            centerInsufficientSlides: true,
            watchOverflow: true,
            pagination: { el: '.testimonialSwiper .swiper-pagination', clickable: true },
            breakpoints: { 768: { slidesPerView: 2 }, 1024: { slidesPerView: 3 } }
        });
    }

    // ------------------------------------------
    // FAQ ACCORDION
    // ------------------------------------------
    const faqBtns = document.querySelectorAll('.faq-btn');
    faqBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const content = btn.nextElementSibling;
            const icon = btn.querySelector('i');
            content.classList.toggle('hidden');
            icon.classList.toggle('rotate-180');
        });
    });

    // ------------------------------------------
    // FILTROS DO PORTFÓLIO
    // ------------------------------------------
    const filterBtns = document.querySelectorAll('.filter-btn');
    const portfolioItems = document.querySelectorAll('.portfolio-item');

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => {
                b.classList.remove('bg-primary', 'text-white', 'border-primary', 'shadow-[0_0_15px_rgba(59,130,246,0.4)]');
                b.classList.add('glass', 'text-grayLight', 'border-white/20');
            });
            btn.classList.remove('glass', 'text-grayLight', 'border-white/20');
            btn.classList.add('bg-primary', 'text-white', 'border-primary', 'shadow-[0_0_15px_rgba(59,130,246,0.4)]');

            filterBtns.forEach(b=>b.setAttribute('aria-pressed',String(b===btn)));
            const filterValue = btn.getAttribute('data-filter');
            let visible = 0;
            portfolioItems.forEach(item => {
                const matches = filterValue === 'all' || item.dataset.category === filterValue;
                item.style.display = matches ? '' : 'none';
                if (matches) visible++;
            });
            document.getElementById('portfolio-empty')?.classList.toggle('hidden', visible > 0);
            window.AOS?.refresh();

        });
    });

    // ------------------------------------------
    // MODAL DO PORTFÓLIO
    // ------------------------------------------
    const modal = document.getElementById('projectModal');
    if (modal) {
        const modalOverlay = document.querySelector('.modal-overlay');
        const closeBtns = document.querySelectorAll('.modal-close, .modal-close-link');
        const modalTechs = document.getElementById('modal-techs');
        const externalLinkBtn = document.getElementById('modal-external-link'); 

        let selectedProject = null;
        document.addEventListener('pm:languagechange', () => {
            if (!selectedProject) return;
            document.getElementById('modal-type').textContent = selectedProject.dataset.type;
            document.getElementById('modal-desc').textContent = selectedProject.dataset.desc;
        });
        document.querySelectorAll('.open-modal-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault(); 
                
                const projectCard = btn.closest('.portfolio-item');
                selectedProject = projectCard;
                const title = projectCard.getAttribute('data-title');
                const type = projectCard.getAttribute('data-type');
                const img = projectCard.getAttribute('data-img');
                const desc = projectCard.getAttribute('data-desc');
                const techs = (projectCard.getAttribute('data-tech') || '').split(',').filter(Boolean); 
                const link = projectCard.getAttribute('data-link'); 

                document.getElementById('modal-title').innerText = title;
                document.getElementById('modal-type').innerText = type;
                const modalImg = document.getElementById('modal-img');
                modalImg.toggleAttribute('hidden', !img);
                if (img) modalImg.src = img; else modalImg.removeAttribute('src');
                document.getElementById('modal-img-placeholder')?.classList.toggle('hidden', !!img);
                document.getElementById('modal-desc').innerText = desc;

                if (link && link !== "") {
                    externalLinkBtn.href = link;
                    externalLinkBtn.style.display = 'flex'; 
                } else {
                    externalLinkBtn.style.display = 'none'; 
                }

                modalTechs.innerHTML = '';
                techs.forEach(tech => {
                    const badge = document.createElement('span');
                    badge.className = 'bg-primary/10 border border-primary/30 text-lightBlue px-3 py-1 rounded-full text-xs font-medium whitespace-nowrap';
                    badge.innerText = tech.trim();
                    modalTechs.appendChild(badge);
                });

                modal.classList.remove('hidden');
                setTimeout(() => {
                    modal.classList.remove('opacity-0');
                    modal.querySelector('.glass-card').classList.remove('scale-95');
                    modal.querySelector('.glass-card').classList.add('scale-100');
                }, 10);
                
                document.body.style.overflow = 'hidden'; 
            });
        });

        const closeModal = () => {
            selectedProject = null;
            modal.classList.add('opacity-0');
            modal.querySelector('.glass-card').classList.remove('scale-100');
            modal.querySelector('.glass-card').classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }, 300);
        };

        closeBtns.forEach(btn => btn.addEventListener('click', closeModal));
        modalOverlay.addEventListener('click', closeModal);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });
    }
});


// ==========================================
