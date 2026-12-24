<?php
use App\Models\Article;
use App\Core\ImageUpload;
$escape=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$cover=ImageUpload::url((string)$article['image']);
$category=Article::CATEGORIES[$article['category']]??$article['category'];
?>
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">

<?php require dirname(__DIR__, 1) . '/components/article/head.php'; ?>

<body class="antialiased selection:bg-primary selection:text-white">


    <!-- ============================= -->
    <!-- HEADER -->
    <!-- ============================= -->

    <?php require dirname(__DIR__, 1) . '/components/article/header.php'; ?>



    <!-- ============================= -->
    <!-- HERO ARTIGO -->
    <!-- ============================= -->

    <main>

        <section
            class="relative pt-36 md:pt-44 pb-14 overflow-hidden">

            <!-- Glow -->

            <div
                class="absolute top-0 left-1/2 -translate-x-1/2 w-[700px] h-[350px] bg-primary/10 rounded-full blur-[130px]">
            </div>


            <div
                class="max-w-5xl mx-auto px-4 sm:px-6 relative z-10">


                <!-- Breadcrumb -->

                <div
                    class="flex flex-wrap items-center gap-2 text-sm text-grayLight mb-8"
                    data-aos="fade-up">

                    <a
                        href="<?= htmlspecialchars(base_url(), ENT_QUOTES, 'UTF-8') ?>"
                        class="hover:text-primary transition">

                        Início

                    </a>

                    <i class="fa-solid fa-chevron-right text-xs"></i>

                    <a
                        href="<?= htmlspecialchars(base_url('blog'), ENT_QUOTES, 'UTF-8') ?>"
                        class="hover:text-primary transition">

                        Blog

                    </a>

                    <i class="fa-solid fa-chevron-right text-xs"></i>

                    <span class="text-primary">

                        <?= $escape($category) ?>

                    </span>

                </div>


                <!-- Categoria -->

                <span
                    class="inline-flex items-center gap-2 bg-primary/10 text-primary border border-primary/20 px-4 py-2 rounded-full text-xs font-bold uppercase tracking-wider mb-6"
                    data-aos="fade-up">

                    <i class="fa-solid fa-code"></i>

                    <?= $escape($category) ?>

                </span>


                <!-- Título -->

                <h1
                    class="text-4xl md:text-6xl font-bold leading-tight mb-7 max-w-4xl"
                    data-aos="fade-up"
                    data-aos-delay="50">

                    <?= $escape($article['title']) ?>

                </h1>


                <!-- Resumo -->

                <p
                    class="text-lg md:text-xl text-grayLight leading-relaxed max-w-3xl mb-8"
                    data-aos="fade-up"
                    data-aos-delay="100">

                    <?= $escape($article['summary']) ?>

                </p>


                <!-- Meta -->

                <div
                    class="flex flex-wrap items-center gap-5 text-sm text-grayLight"
                    data-aos="fade-up"
                    data-aos-delay="150">

                    <span
                        class="flex items-center gap-2">

                        <i class="fa-regular fa-user text-primary"></i>

                        <span translate="no"><?= $escape($article['author']) ?></span>

                    </span>

                    <span
                        class="flex items-center gap-2">

                        <i class="fa-regular fa-calendar text-primary"></i>

                        <?= $escape(Article::dateLabel($article['date'])) ?>

                    </span>

                    <span
                        class="flex items-center gap-2">

                        <i class="fa-regular fa-clock text-primary"></i>

                        <?= (int)$article['minutes'] ?> min de leitura

                    </span>

                </div>

            </div>

        </section>



        <!-- ============================= -->
        <!-- CAPA -->
        <!-- ============================= -->

        <?php if ($cover!==''): ?>
        <section class="pb-16">

            <div
                class="max-w-7xl mx-auto px-4 sm:px-6"
                data-aos="fade-up">

                <div
                    class="relative h-[300px] md:h-[520px] rounded-3xl overflow-hidden border border-white/10">

                    <img
                        src="<?= $escape($cover) ?>"
                        alt="<?= $escape($article['title']) ?>"
                        class="w-full h-full object-cover">

                    <div
                        class="absolute inset-0 bg-gradient-to-t from-bgMain/60 via-transparent to-transparent">
                    </div>

                </div>

            </div>

        </section>
        <?php endif; ?>



        <!-- ============================= -->
        <!-- CONTEÚDO -->
        <!-- ============================= -->

        <section class="pb-24">

            <div
                class="max-w-7xl mx-auto px-4 sm:px-6">

                <div
                    class="grid lg:grid-cols-[1fr_300px] gap-12">


                    <!-- ============================= -->
                    <!-- ARTIGO -->
                    <!-- ============================= -->

                    <article
                        class="article-content max-w-3xl"
                        data-aos="fade-up">


                        <?= $formatted['html'] ?>

                        <!-- Compartilhar -->

                        <div
                            class="mt-16 pt-8 border-t border-white/10">

                            <p
                                class="text-white font-semibold mb-5">

                                Compartilhe este artigo

                            </p>


                            <div
                                class="flex flex-wrap gap-3">


                                <button
                                    class="share-btn w-11 h-11 rounded-full border border-white/10 bg-white/5 flex items-center justify-center"
                                    data-share="whatsapp"
                                    aria-label="Compartilhar no WhatsApp">

                                    <i
                                        class="fa-brands fa-whatsapp">
                                    </i>

                                </button>


                                <button
                                    class="share-btn w-11 h-11 rounded-full border border-white/10 bg-white/5 flex items-center justify-center"
                                    data-share="facebook"
                                    aria-label="Compartilhar no Facebook">

                                    <i
                                        class="fa-brands fa-facebook-f">
                                    </i>

                                </button>


                                <button
                                    class="share-btn w-11 h-11 rounded-full border border-white/10 bg-white/5 flex items-center justify-center"
                                    data-share="linkedin"
                                    aria-label="Compartilhar no LinkedIn">

                                    <i
                                        class="fa-brands fa-linkedin-in">
                                    </i>

                                </button>


                                <button
                                    id="copy-link"
                                    class="share-btn inline-flex items-center gap-2 h-11 px-4 rounded-full border border-white/10 bg-white/5">

                                    <i class="fa-solid fa-link"></i>

                                    <span class="text-sm" id="copy-link-label" translate="no">
                                        Copiar link
                                    </span>

                                </button>

                            </div>

                        </div>

                    </article>



                    <!-- ============================= -->
                    <!-- SIDEBAR -->
                    <!-- ============================= -->

                    <aside class="hidden lg:block">

                        <div
                            class="sticky top-28 space-y-6">


                            <?php if($formatted['toc']): ?>
                            <!-- Sumário -->

                            <div
                                class="glass-card border border-white/10 rounded-2xl p-6">

                                <div
                                    class="flex items-center gap-2 mb-5">

                                    <i
                                        class="fa-solid fa-list text-primary">
                                    </i>

                                    <h3 class="font-bold">

                                        Neste artigo

                                    </h3>

                                </div>


                                <nav class="flex flex-col gap-3 text-sm text-grayLight">
                                    <?php foreach($formatted['toc'] as $section): ?>
                                        <a href="#<?= $escape($section['id']) ?>" class="toc-link hover:text-primary transition break-words"><?= $escape($section['title']) ?></a>
                                    <?php endforeach; ?>
                                </nav>

                            </div>


                            <?php endif; ?>
                            <!-- Mini CTA -->

                            <div
                                class="glass-card border border-primary/20 rounded-2xl p-6 relative overflow-hidden">

                                <div
                                    class="absolute -top-16 -right-16 w-36 h-36 rounded-full bg-primary/20 blur-3xl">
                                </div>


                                <div class="relative z-10">

                                    <div
                                        class="w-11 h-11 bg-primary/15 rounded-xl flex items-center justify-center text-primary mb-4">

                                        <i
                                            class="fa-solid fa-rocket">
                                        </i>

                                    </div>


                                    <h3
                                        class="font-bold text-lg mb-3">

                                        Precisa de um site profissional?

                                    </h3>


                                    <p
                                        class="text-grayLight text-sm leading-relaxed mb-5">

                                        Criamos soluções digitais modernas,
                                        responsivas e focadas em resultados.

                                    </p>


                                    <a
                                        href="<?= htmlspecialchars(base_url(), ENT_QUOTES, 'UTF-8') ?>#contato"
                                        class="inline-flex items-center gap-2 text-primary font-semibold text-sm hover:text-lightBlue">

                                        Solicitar orçamento

                                        <i
                                            class="fa-solid fa-arrow-right text-xs">
                                        </i>

                                    </a>

                                </div>

                            </div>

                        </div>

                    </aside>

                </div>

            </div>

        </section>



        <!-- ============================= -->
        <!-- CTA PRINCIPAL -->
        <!-- ============================= -->

        <section class="py-20 bg-bgSec border-y border-white/5">

            <div
                class="max-w-5xl mx-auto px-4 sm:px-6">

                <div
                    class="glass-card border border-white/10 rounded-3xl p-8 md:p-14 text-center relative overflow-hidden"
                    data-aos="fade-up">


                    <div
                        class="absolute -top-28 -right-28 w-72 h-72 bg-primary/20 rounded-full blur-[100px]">
                    </div>


                    <div
                        class="absolute -bottom-28 -left-28 w-72 h-72 bg-darkBlue/30 rounded-full blur-[100px]">
                    </div>


                    <div
                        class="relative z-10">


                        <span
                            class="text-primary uppercase tracking-wider text-sm font-semibold">

                            PrimeMarke

                        </span>


                        <h2
                            class="text-3xl md:text-4xl font-bold mt-3 mb-5">

                            Sua empresa também pode ter uma presença digital profissional

                        </h2>


                        <p
                            class="text-grayLight max-w-2xl mx-auto mb-8 leading-relaxed">

                            Desenvolvemos sites, landing pages, lojas virtuais,
                            catálogos digitais e páginas de links pensadas para
                            fortalecer sua marca.

                        </p>


                        <a
                            href="<?= htmlspecialchars(base_url(), ENT_QUOTES, 'UTF-8') ?>#contato"
                            class="inline-flex items-center gap-2 bg-primary text-white px-8 py-4 rounded-full font-bold glow-btn">

                            <i
                                class="fa-brands fa-whatsapp">
                            </i>

                            Solicitar orçamento

                        </a>

                    </div>

                </div>

            </div>

        </section>



        <!-- ============================= -->
        <!-- RELACIONADOS -->
        <!-- ============================= -->

        <?php if($related): ?>
        <section class="py-24 bg-bgMain">

            <div
                class="max-w-7xl mx-auto px-4 sm:px-6">


                <div
                    class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-12"
                    data-aos="fade-up">

                    <div>

                        <span
                            class="text-primary uppercase tracking-wider text-sm font-semibold">

                            Continue aprendendo

                        </span>

                        <h2
                            class="text-3xl md:text-4xl font-bold mt-2">

                            Artigos relacionados

                        </h2>

                    </div>


                    <a
                        href="<?= htmlspecialchars(base_url('blog'), ENT_QUOTES, 'UTF-8') ?>"
                        class="text-grayLight hover:text-primary transition inline-flex items-center gap-2">

                        Ver todos

                        <i
                            class="fa-solid fa-arrow-right text-sm">
                        </i>

                    </a>

                </div>


                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <?php foreach($related as $post): ?>
                        <?php $large=false; require dirname(__DIR__) . '/components/blog/card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

    </main>



    <!-- ============================= -->
    <!-- FOOTER -->
    <!-- ============================= -->

    <?php require dirname(__DIR__, 1) . '/components/article/footer.php'; ?>



    <!-- Voltar ao topo -->

    <button
        id="backToTop" aria-label="Voltar ao topo"
        class="fixed bottom-6 right-6 w-12 h-12 bg-primary rounded-full text-white shadow-[0_0_15px_rgba(59,130,246,0.6)] flex items-center justify-center opacity-0 pointer-events-none transition-all duration-300 z-50">

        <i
            class="fa-solid fa-arrow-up">
        </i>

    </button>



    <!-- Scripts -->

    <script
        src="https://unpkg.com/aos@2.3.1/dist/aos.js">
    </script>


    <script>

        // ==========================================
        // AOS
        // ==========================================

        window.AOS?.init({
            duration: 800,
            once: true,
            offset: 50
        });



        // ==========================================
        // COMPARTILHAMENTO
        // ==========================================

        


        document
            .querySelectorAll('[data-share]')
            .forEach(button => {

                button.addEventListener('click', () => {

                    const network = button.dataset.share;
                    const pageUrl = encodeURIComponent(window.location.href);
                    const pageTitle = encodeURIComponent(document.title);

                    let url = '';


                    if (network === 'whatsapp') {

                        url =
                            `https://wa.me/?text=${pageTitle}%20${pageUrl}`;

                    }


                    if (network === 'facebook') {

                        url =
                            `https://www.facebook.com/sharer/sharer.php?u=${pageUrl}`;

                    }


                    if (network === 'linkedin') {

                        url =
                            `https://www.linkedin.com/sharing/share-offsite/?url=${pageUrl}`;

                    }


                    if (url) {

                        window.open(
                            url,
                            '_blank',
                            'noopener,noreferrer,width=700,height=500'
                        );

                    }

                });

            });



        // ==========================================
        // COPIAR LINK
        // ==========================================

        const copyLink = document.getElementById('copy-link');
        let copyState = 'Copiar link';
        const renderCopyLabel = () => {
            const label = copyLink?.querySelector('span');
            if (label) label.textContent = window.PMTranslation?.text(copyState) ?? copyState;
        };
        document.addEventListener('pm:languagechange', renderCopyLabel);


        copyLink?.addEventListener('click', async () => {

            const text =
                copyLink.querySelector('span');


            try {

                await navigator.clipboard.writeText(
                    window.location.href
                );


                copyState = 'Link copiado!'; renderCopyLabel();


                setTimeout(() => {

                    copyState = 'Copiar link'; renderCopyLabel();

                }, 2000);


            } catch {

                copyState = 'Não foi possível copiar'; renderCopyLabel();

            }

        });



        // ==========================================
        // SUMÁRIO ATIVO
        // ==========================================

        const sections =
            document.querySelectorAll(
                '.article-content h2[id]'
            );

        const tocLinks =
            document.querySelectorAll(
                '.toc-link'
            );


        window.addEventListener('scroll', () => {

            let current = '';


            sections.forEach(section => {

                const sectionTop = section.getBoundingClientRect().top + window.scrollY - 180;


                if (
                    window.scrollY >= sectionTop
                ) {

                    current =
                        section.getAttribute('id');

                }

            });


            tocLinks.forEach(link => {

                link.classList.remove('active');


                if (
                    link.getAttribute('href') ===
                    `#${current}`
                ) {

                    link.classList.add('active');

                }

            });

        });



        // ==========================================
        // VOLTAR AO TOPO
        // ==========================================

        const backToTop =
            document.getElementById('backToTop');


        window.addEventListener('scroll', () => {

            if (
                window.scrollY > 500
            ) {

                backToTop.classList.remove(
                    'opacity-0',
                    'pointer-events-none'
                );

            } else {

                backToTop.classList.add(
                    'opacity-0',
                    'pointer-events-none'
                );

            }

        });


        backToTop?.addEventListener('click', () => {

            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });

        });

    </script>


    <!-- Traduções -->

    <script defer src="<?= htmlspecialchars(base_url('public/assets/js/site-common.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>

</html>