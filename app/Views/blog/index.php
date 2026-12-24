<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">

<?php require dirname(__DIR__, 1) . '/components/blog/head.php'; ?>

<body class="antialiased selection:bg-primary selection:text-white">

    <!-- Header -->
    <?php require dirname(__DIR__, 1) . '/components/blog/header.php'; ?>


    <main data-blog-list>
    <!-- Hero Blog -->
    <section
        class="relative pt-36 pb-20 md:pt-44 md:pb-28 overflow-hidden">

        <!-- Efeitos -->
        <div
            class="absolute top-0 left-1/2 -translate-x-1/2 w-[700px] h-[400px] bg-primary/10 rounded-full blur-[120px]">
        </div>

        <div
            class="absolute right-0 top-40 w-72 h-72 bg-darkBlue/20 rounded-full blur-[100px]">
        </div>


        <div
            class="max-w-7xl mx-auto px-4 sm:px-6 relative z-10">

            <div
                class="max-w-3xl mx-auto text-center"
                data-aos="fade-up">

                <span
                    class="inline-flex items-center gap-2 text-primary uppercase tracking-wider text-sm font-semibold mb-5">

                    <i class="fa-solid fa-newspaper"></i>

                    Blog PrimeMarke

                </span>


                <h1
                    class="text-4xl md:text-6xl font-bold leading-tight mb-6">

                    Ideias, estratégias e tecnologia para

                    <span
                        class="text-transparent bg-clip-text bg-gradient-to-r from-lightBlue to-primary">

                        fazer sua empresa crescer

                    </span>

                </h1>


                <p
                    class="text-grayLight text-lg leading-relaxed max-w-2xl mx-auto mb-10">

                    Conteúdos sobre desenvolvimento web, marketing digital,
                    tecnologia, inteligência artificial e negócios para ajudar
                    empresas a crescer no ambiente digital.

                </p>


                <!-- Busca -->
                <div
                    class="relative max-w-2xl mx-auto">

                    <i
                        class="fa-solid fa-magnifying-glass absolute left-5 top-1/2 -translate-y-1/2 text-grayLight">
                    </i>

                    <input
                        type="search"
                        id="blog-search"
                        placeholder="Pesquisar artigos..."
                        class="blog-search w-full bg-white/5 border border-white/10 rounded-full py-4 pl-14 pr-6 outline-none text-white placeholder:text-gray-500 transition">

                </div>

            </div>

        </div>

    </section>


    <section class="pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <?php require dirname(__DIR__) . '/components/blog/filters.php'; ?>
        </div>
    </section>
    <?php if ($featured): ?>
    <section data-featured-wrapper class="pb-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <?php $post=$featured; $large=true; require dirname(__DIR__) . '/components/blog/card.php'; ?>
        </div>
    </section>
    <?php endif; ?>
    <section class="py-16 bg-bgSec border-t border-white/5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="mb-10"><h2 class="text-3xl md:text-4xl font-bold">Últimos artigos</h2></div>
            <div id="blog-grid" class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($articles as $post): if ($featured && $post['id']===$featured['id']) continue; ?>
                    <?php $large=false; require dirname(__DIR__) . '/components/blog/card.php'; ?>
                <?php endforeach; ?>
            </div>
            <p data-blog-empty class="text-center text-grayLight py-10 <?= $articles ? 'hidden' : '' ?>">Nenhum artigo encontrado.</p>
        </div>
    </section>
    </main>

    <!-- CTA -->
    <section class="py-24 bg-bgMain">

        <div class="max-w-7xl mx-auto px-4 sm:px-6">

            <div
                class="glass-card border border-white/10 rounded-3xl p-8 md:p-14 text-center relative overflow-hidden"
                data-aos="fade-up">

                <div
                    class="absolute -top-28 -right-28 w-72 h-72 bg-primary/20 rounded-full blur-[90px]">
                </div>

                <div
                    class="absolute -bottom-28 -left-28 w-72 h-72 bg-darkBlue/30 rounded-full blur-[90px]">
                </div>


                <div class="relative z-10">

                    <span
                        class="text-primary uppercase text-sm font-semibold tracking-wider">

                        PrimeMarke

                    </span>


                    <h2
                        class="text-3xl md:text-4xl font-bold mt-3 mb-5">

                        Sua empresa está preparada para crescer no digital?

                    </h2>


                    <p
                        class="text-grayLight max-w-2xl mx-auto mb-8 leading-relaxed">

                        Criamos sites, landing pages, lojas virtuais,
                        catálogos digitais e soluções personalizadas para
                        transformar sua presença online.

                    </p>


                    <a
                        href="<?= htmlspecialchars(base_url(), ENT_QUOTES, 'UTF-8') ?>#contato"
                        class="inline-flex items-center gap-2 bg-primary text-white px-8 py-4 rounded-full font-bold glow-btn">

                        <i class="fa-brands fa-whatsapp"></i>

                        Solicitar orçamento

                    </a>

                </div>

            </div>

        </div>

    </section>


    <!-- Footer -->
    <?php require dirname(__DIR__, 1) . '/components/blog/footer.php'; ?>


    <!-- Voltar ao Topo -->
    <button
        id="backToTop" aria-label="Voltar ao topo"
        class="fixed bottom-6 right-6 w-12 h-12 bg-primary rounded-full text-white shadow-[0_0_15px_rgba(59,130,246,0.6)] flex items-center justify-center opacity-0 pointer-events-none transition-all duration-300 z-50">

        <i class="fa-solid fa-arrow-up"></i>

    </button>


    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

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
        // VOLTAR AO TOPO
        // ==========================================

        const backToTop =
            document.getElementById('backToTop');


        window.addEventListener('scroll', () => {

            if (window.scrollY > 500) {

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


        backToTop.addEventListener('click', () => {

            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });

        });

    </script>

    <!-- Caso queira manter seu sistema de tradução -->

    <script defer src="<?= htmlspecialchars(base_url('public/assets/js/site-common.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<script defer src="<?= htmlspecialchars(base_url('public/assets/js/blog-list.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>

</html>