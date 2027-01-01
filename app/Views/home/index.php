<?php use App\Models\SiteSettings as Site; ?>
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">

<?php require dirname(__DIR__, 1) . '/components/home/head.php'; ?>

<body class="antialiased selection:bg-primary selection:text-white">

    <!-- Loading -->
    <div id="loader">
        <div class="spinner"></div>
    </div>

    <!-- Header / Navbar -->
    <?php require dirname(__DIR__, 1) . '/components/home/header.php'; ?>

    <!-- Hero Section -->
    <section id="inicio"
        class="relative min-h-screen flex items-center justify-center pt-20 hero-gradient overflow-hidden">
        <div id="particles-js"></div>
        <div class="container mx-auto px-6 relative z-10 flex flex-col md:flex-row items-center gap-12">

            <!-- Text Content -->
            <div class="md:w-1/2 flex flex-col items-start" data-aos="fade-up" data-aos-duration="1000">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full glass text-primary text-sm font-semibold mb-6">
                    <i class="fa-solid fa-bolt"></i> <?= Site::html('hero_badge') ?>
                </div>
                <h1 class="text-4xl md:text-6xl font-bold leading-tight mb-6">
                    <span><?= Site::html('hero_title') ?></span> <br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-lightBlue to-primary"
                        id="typing-text" translate="no" data-typing-pt="<?= Site::esc(json_encode(Site::lines(Site::get('hero_phrases_pt')),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)) ?>" data-typing-en="<?= Site::esc(json_encode(Site::lines(Site::get('hero_phrases_en')),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)) ?>"><?= Site::esc(Site::lines(Site::get('hero_phrases_pt'))[0]??'') ?></span>
                </h1>
                <p class="text-grayLight text-lg mb-8 max-w-lg">
                    <?= Site::html('hero_description') ?>
                </p>
                <div class="flex flex-col sm:flex-row gap-4 w-full sm:w-auto">
                    <a href="<?= Site::esc(Site::contactUrl('#contato')) ?>"
                        class="bg-primary text-center text-white px-8 py-3.5 rounded-full font-bold glow-btn">
                        Solicitar orçamento
                    </a>
                    <a href="#portfolio"
                        class="glass text-center text-white px-8 py-3.5 rounded-full font-bold hover:bg-white/10 transition">
                        Ver nossos projetos
                    </a>
                </div>
            </div>

            <!-- Image/Mockup -->
            <div class="md:w-1/2" data-aos="zoom-in" data-aos-delay="200" data-aos-duration="1200">
                <div
                    class="relative w-full h-[400px] md:h-[500px] glass rounded-2xl flex items-center justify-center overflow-hidden border border-white/10 shadow-[0_0_50px_rgba(30,58,138,0.3)] group">
                    <i
                        class="fa-solid fa-laptop-code text-9xl text-primary/80 group-hover:scale-110 transition duration-500"></i>
                    <div class="absolute inset-0 bg-gradient-to-tr from-darkBlue/40 to-transparent"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Sobre Section -->
    <section id="sobre" class="py-24 bg-bgMain relative border-t border-white/5">
        <div class="container mx-auto px-6 grid md:grid-cols-2 gap-16 items-center">
            <div data-aos="fade-right">
                <h2 class="text-3xl md:text-4xl font-bold mb-6"><?= Site::html('about_title') ?> <span
                        class="text-primary"><?= Site::html('about_highlight') ?></span></h2>
                <p class="text-grayLight mb-6 leading-relaxed">
                    <?= Site::html('about_description') ?>
                </p>
                <?php if(Site::lines(Site::get('about_features'))):?>
                <div class="grid grid-cols-2 gap-4">
                    <?php foreach(Site::lines(Site::get('about_features')) as $feature):?>
                    <div class="flex items-center gap-2 min-w-0"><i class="fa-solid fa-check text-primary shrink-0"></i><span class="break-words"><?= Site::esc($feature) ?></span></div>
                    <?php endforeach;?>
                </div>
                <?php endif;?>
            </div>
            <div class="relative" data-aos="fade-left">
                <div class="absolute -inset-4 bg-primary/20 blur-3xl rounded-full"></div>
                <?php if(Site::image('about_image')!==''):?>
                <img src="<?= Site::esc(Site::image('about_image')) ?>" alt="<?= Site::esc(\App\Models\Media::alt(Site::get('about_image'),'Equipe '.Site::get('brand_name'))) ?>" class="rounded-2xl relative z-10 border border-white/10">
                <?php else:?><div class="glass-card relative z-10 rounded-2xl flex items-center justify-center min-h-[280px]"><i class="fa-solid fa-laptop-code text-7xl text-primary"></i></div><?php endif;?>
            </div>
        </div>
    </section>

    <!-- Serviços Section -->
    <section id="servicos" class="py-24 bg-bgSec border-t border-white/5">
        <div class="container mx-auto px-6">
            <div class="text-center mb-16" data-aos="fade-up">
                <span class="text-primary font-semibold tracking-wider uppercase text-sm"><?= Site::html('services_badge') ?></span>
                <h2 class="text-3xl md:text-4xl font-bold mt-2"><?= Site::html('services_title') ?></h2>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                <!-- Card 1 -->
                <div class="glass-card p-8 rounded-2xl hover-glow transition-all duration-300" data-aos="fade-up"
                    data-aos-delay="100">
                    <div
                        class="w-14 h-14 rounded-full bg-primary/20 flex items-center justify-center text-2xl text-primary mb-6">
                        <i class="fa-solid fa-code"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3"><?= Site::html('service_1_title') ?></h3>
                    <p class="text-grayLight text-sm"><?= Site::html('service_1_description') ?></p>
                </div>
                <!-- Card 2 -->
                <div class="glass-card p-8 rounded-2xl hover-glow transition-all duration-300" data-aos="fade-up"
                    data-aos-delay="200">
                    <div
                        class="w-14 h-14 rounded-full bg-primary/20 flex items-center justify-center text-2xl text-primary mb-6">
                        <i class="fa-solid fa-rocket"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3"><?= Site::html('service_2_title') ?></h3>
                    <p class="text-grayLight text-sm"><?= Site::html('service_2_description') ?></p>
                </div>
                <!-- Card 3 -->
                <div class="glass-card p-8 rounded-2xl hover-glow transition-all duration-300" data-aos="fade-up"
                    data-aos-delay="300">
                    <div
                        class="w-14 h-14 rounded-full bg-primary/20 flex items-center justify-center text-2xl text-primary mb-6">
                        <i class="fa-solid fa-store"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3"><?= Site::html('service_3_title') ?></h3>
                    <p class="text-grayLight text-sm"><?= Site::html('service_3_description') ?></p>
                </div>
                <!-- Card 4 -->
                <div class="glass-card p-8 rounded-2xl hover-glow transition-all duration-300" data-aos="fade-up"
                    data-aos-delay="400">
                    <div
                        class="w-14 h-14 rounded-full bg-primary/20 flex items-center justify-center text-2xl text-primary mb-6">
                        <i class="fa-solid fa-book-open"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3"><?= Site::html('service_4_title') ?></h3>
                    <p class="text-grayLight text-sm"><?= Site::html('service_4_description') ?></p>
                </div>
                <!-- Card 5 - <?= Site::html('service_5_title') ?> -->
                <div class="glass-card p-8 rounded-2xl hover-glow transition-all duration-300" data-aos="fade-up"
                    data-aos-delay="700">
                    <div
                        class="w-14 h-14 rounded-full bg-primary/20 flex items-center justify-center text-2xl text-primary mb-6">
                        <i class="fa-solid fa-link"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3">
                        Página de Links
                    </h3>
                    <p class="text-grayLight text-sm">
                        <?= Site::html('service_5_description') ?>
                    </p>
                </div>
                <!-- Card 6 -->
                <div class="glass-card p-8 rounded-2xl hover-glow transition-all duration-300" data-aos="fade-up"
                    data-aos-delay="600">
                    <div
                        class="w-14 h-14 rounded-full bg-primary/20 flex items-center justify-center text-2xl text-primary mb-6">
                        <i class="fa-solid fa-headset"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3"><?= Site::html('service_6_title') ?></h3>
                    <p class="text-grayLight text-sm"><?= Site::html('service_6_description') ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Portfólio Section -->
    <section id="portfolio" class="py-24 bg-bgMain border-t border-white/5">
        <div class="container mx-auto px-6">

            <!-- Título da Seção -->
            <div class="text-center mb-12" data-aos="fade-up">
                <span class="text-primary font-semibold tracking-wider uppercase text-sm"><?= Site::html('portfolio_badge') ?></span>
                <h2 class="text-3xl md:text-4xl font-bold mt-2"><?= Site::html('portfolio_title') ?></h2>
                <p class="text-grayLight mt-4 max-w-2xl mx-auto"><?= Site::html('portfolio_description') ?></p>
            </div>

            <!-- Botões de Filtro -->
            <div class="flex flex-wrap justify-center gap-3 mb-12" data-aos="fade-up" data-aos-delay="100">
                <?php foreach (['all'=>'Todos']+\App\Models\Category::labels('project') as $key=>$label): ?>
                <button type="button" class="filter-btn <?= $key==='all'?'bg-primary text-white border border-primary shadow-[0_0_15px_rgba(59,130,246,0.4)]':'glass text-grayLight hover:text-white border border-white/20 hover:border-primary' ?> px-6 py-2 rounded-full text-sm font-medium transition-all" data-filter="<?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?>" aria-pressed="<?= $key==='all'?'true':'false' ?>"><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?></button>
                <?php endforeach; ?>
            </div>

            <!-- Projetos carregados pelo Model (Bloco 05) -->
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8" id="portfolio-grid">
                <?php foreach (($projects ?? []) as $project): ?>
                    <?php require dirname(__DIR__) . '/components/portfolio/card.php'; ?>
                <?php endforeach; ?>
            </div>
            <p id="portfolio-empty" class="text-center text-grayLight <?= $projects ? 'hidden' : '' ?>">Nenhum projeto encontrado.</p>

            <div class="text-center mt-12">
                <a href="<?= Site::esc(Site::contactUrl('#contato')) ?>"
                    class="inline-flex items-center gap-2 text-white bg-white/5 border border-white/10 hover:bg-white/10 px-6 py-3 rounded-full font-medium transition-colors">
                    Quer um projeto como esses? Fale conosco <i class="fa-solid fa-arrow-right text-sm"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Blog Section -->
    <section id="blog" data-blog-list class="py-24 bg-bgSec border-t border-white/5">

        <div class="container mx-auto px-6">

            <!-- Cabeçalho -->
            <div class="text-center mb-16" data-aos="fade-up">

                <span class="text-primary font-semibold tracking-wider uppercase text-sm">
                    Blog <span translate="no"><?= Site::html('brand_name') ?></span>
                </span>

                <h2 class="text-3xl md:text-4xl font-bold mt-2">
                    <?= Site::html('home_blog_title') ?>
                    <span class="text-primary">
                        <?= Site::html('home_blog_highlight') ?>
                    </span>
                </h2>

                <p class="text-grayLight mt-4 max-w-2xl mx-auto leading-relaxed">
                    <?= Site::html('home_blog_description') ?>
                </p>

            </div>


            <?php require dirname(__DIR__) . '/components/blog/filters.php'; ?>
            <?php if ($featured): ?>
            <div data-featured-wrapper class="mb-12">
                <?php $post=$featured; $large=true; require dirname(__DIR__) . '/components/blog/card.php'; ?>
            </div>
            <?php endif; ?>
            <div id="blog-grid" class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($articles as $post): ?>
                    <?php $large=false; require dirname(__DIR__) . '/components/blog/card.php'; ?>
                <?php endforeach; ?>
            </div>
            <p data-blog-empty class="text-center text-grayLight py-10 <?= $featured || $articles ? 'hidden' : '' ?>">Nenhum artigo encontrado.</p>

            <!-- Botão -->
            <div class="text-center mt-14" data-aos="fade-up">

                <a href="<?= htmlspecialchars(base_url('blog'), ENT_QUOTES, 'UTF-8') ?>"
                    class="inline-flex items-center gap-3 bg-primary text-white px-8 py-3.5 rounded-full font-semibold glow-btn transition-all hover:scale-105">

                    Ver todos os artigos

                    <i class="fa-solid fa-arrow-right"></i>

                </a>

            </div>


            <!-- CTA -->
            <div class="mt-20 glass-card border border-white/10 rounded-2xl p-8 md:p-12 text-center relative overflow-hidden"
                data-aos="fade-up">

                <!-- Decoração -->
                <div class="absolute -top-24 -right-24 w-64 h-64 bg-primary/20 rounded-full blur-3xl">
                </div>

                <div class="absolute -bottom-24 -left-24 w-64 h-64 bg-darkBlue/30 rounded-full blur-3xl">
                </div>


                <div class="relative z-10">

                    <span class="text-primary font-semibold text-sm uppercase tracking-wider">

                        <?= Site::html('home_blog_cta_badge') ?>

                    </span>

                    <h3 class="text-2xl md:text-3xl font-bold mt-3 mb-4">

                        <?= Site::html('home_blog_cta_title') ?>

                    </h3>

                    <p class="text-grayLight max-w-2xl mx-auto mb-8">

                        <?= Site::html('home_blog_cta_description') ?>

                    </p>


                    <a href="<?= Site::esc(Site::contactUrl('#contato')) ?>"
                        class="inline-flex items-center gap-2 bg-primary text-white px-8 py-3.5 rounded-full font-bold glow-btn">

                        <i class="<?= Site::whatsappUrl()!==''?'fa-brands fa-whatsapp':'fa-solid fa-envelope' ?>"></i>

                        Solicitar orçamento

                    </a>

                </div>

            </div>

        </div>

    </section>

    <!-- Números (Contadores) -->
    <!-- <section class="py-16 bg-primary relative overflow-hidden">
        <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-10"></div>
        <div class="container mx-auto px-6 grid grid-cols-2 md:grid-cols-4 gap-8 text-center relative z-10">
            <div data-aos="zoom-in">
                <div class="text-4xl md:text-5xl font-bold mb-2">+<span class="counter" data-target="100">0</span></div>
                <div class="text-sm font-medium uppercase tracking-wider text-white/80">Projetos Entregues</div>
            </div>
            <div data-aos="zoom-in" data-aos-delay="100">
                <div class="text-4xl md:text-5xl font-bold mb-2"><span class="counter" data-target="98">0</span>%</div>
                <div class="text-sm font-medium uppercase tracking-wider text-white/80">Clientes Satisfeitos</div>
            </div>
            <div data-aos="zoom-in" data-aos-delay="200">
                <div class="text-4xl md:text-5xl font-bold mb-2"><span class="counter" data-target="24">0</span>h</div>
                <div class="text-sm font-medium uppercase tracking-wider text-white/80">Tempo de Resposta</div>
            </div>
            <div data-aos="zoom-in" data-aos-delay="300">
                <div class="text-4xl md:text-5xl font-bold mb-2"><span class="counter" data-target="100">0</span>%</div>
                <div class="text-sm font-medium uppercase tracking-wider text-white/80">Sites Responsivos</div>
            </div>
        </div>
    </section> -->

    <!-- Processo Section -->
    <!-- <section class="py-24 bg-bgMain border-t border-white/5">
        <div class="container mx-auto px-6">
            <div class="text-center mb-16" data-aos="fade-up">
                <h2 class="text-3xl md:text-4xl font-bold">Nosso Processo de Trabalho</h2>
                <p class="text-grayLight mt-4">Transparência e agilidade do início ao fim.</p>
            </div>
            
            <div class="flex flex-col md:flex-row justify-between items-center md:items-start gap-8 relative">
                <div class="hidden md:block absolute top-10 left-0 w-full h-0.5 bg-white/10 z-0"></div>
                
                <div class="relative z-10 flex flex-col items-center text-center max-w-[120px]" data-aos="fade-up" data-aos-delay="100">
                    <div class="w-20 h-20 rounded-full bg-bgSec border-2 border-primary flex items-center justify-center text-2xl font-bold mb-4 shadow-[0_0_15px_#3B82F6]">1</div>
                    <h4 class="font-bold">Briefing</h4>
                </div>
                <div class="relative z-10 flex flex-col items-center text-center max-w-[120px]" data-aos="fade-up" data-aos-delay="200">
                    <div class="w-20 h-20 rounded-full bg-bgSec border-2 border-white/20 flex items-center justify-center text-2xl font-bold mb-4">2</div>
                    <h4 class="font-bold">Planejamento</h4>
                </div>
                <div class="relative z-10 flex flex-col items-center text-center max-w-[120px]" data-aos="fade-up" data-aos-delay="300">
                    <div class="w-20 h-20 rounded-full bg-bgSec border-2 border-white/20 flex items-center justify-center text-2xl font-bold mb-4">3</div>
                    <h4 class="font-bold">Design</h4>
                </div>
                <div class="relative z-10 flex flex-col items-center text-center max-w-[120px]" data-aos="fade-up" data-aos-delay="400">
                    <div class="w-20 h-20 rounded-full bg-bgSec border-2 border-white/20 flex items-center justify-center text-2xl font-bold mb-4">4</div>
                    <h4 class="font-bold">Código</h4>
                </div>
                <div class="relative z-10 flex flex-col items-center text-center max-w-[120px]" data-aos="fade-up" data-aos-delay="500">
                    <div class="w-20 h-20 rounded-full bg-bgSec border-2 border-white/20 flex items-center justify-center text-2xl font-bold mb-4">5</div>
                    <h4 class="font-bold">Testes</h4>
                </div>
                <div class="relative z-10 flex flex-col items-center text-center max-w-[120px]" data-aos="fade-up" data-aos-delay="600">
                    <div class="w-20 h-20 rounded-full bg-primary border-2 border-primary flex items-center justify-center text-2xl font-bold mb-4 glow-btn text-white">6</div>
                    <h4 class="font-bold">Entrega</h4>
                </div>
            </div>
        </div>
    </section> -->

    <!-- Depoimentos reais, autorizados pelo cliente e moderados pela equipe -->
    <section id="depoimentos" class="py-24 bg-bgSec border-t border-white/5 overflow-hidden">
        <div class="container mx-auto px-6">
            <div class="text-center mb-12" data-aos="fade-up">
                <h2 class="text-3xl md:text-4xl font-bold">O que nossos clientes dizem</h2>
            </div>
            <?php if($testimonials):?>
            <div class="swiper testimonialSwiper" data-aos="fade-up" data-aos-delay="200">
                <div class="swiper-wrapper pb-12">
                    <?php foreach($testimonials as $review):?>
                    <article class="swiper-slide glass p-8 rounded-2xl border border-white/10 pm-testimonial-card">
                        <div class="flex text-primary mb-4 text-sm" role="img" aria-label="<?= (int)$review['rating'] ?> de 5 estrelas">
                            <?php for($i=1;$i<=5;$i++):?><i aria-hidden="true" class="<?= $i<=(int)$review['rating']?'fa-solid text-primary':'fa-regular text-grayLight' ?> fa-star"></i><?php endfor;?>
                        </div>
                        <p class="text-grayLight mb-6 italic pm-testimonial-quote">“<?= Site::esc($review['testimonial']) ?>”</p>
                        <div class="flex items-center gap-4 pm-testimonial-author">
                            <div translate="no" class="pm-testimonial-avatar" aria-hidden="true"><?= Site::esc(\App\Models\Testimonial::initials($review['public_name'])) ?></div>
                            <div class="min-w-0">
                                <h4 translate="no" class="font-bold break-words"><?= Site::esc($review['public_name']) ?></h4>
                                <?php if($review['public_company']!==''):?><span translate="no" class="text-xs text-grayLight break-words"><?= Site::esc($review['public_company']) ?></span><?php endif;?>
                            </div>
                        </div>
                    </article>
                    <?php endforeach;?>
                </div>
                <div class="swiper-pagination"></div>
            </div>
            <?php else:?>
              <div class="max-w-xl mx-auto text-center glass border border-white/10 rounded-2xl p-8" data-aos="fade-up">
                <div class="text-primary text-2xl mb-3"><i class="fa-regular fa-star" aria-hidden="true"></i></div>
                <p class="text-grayLight">Ainda não há depoimentos publicados. Sua experiência pode ser a primeira!</p>
              </div>
            <?php endif;?>
            <div class="mt-10 text-center" data-aos="fade-up">
                <p class="text-grayLight mb-4">Já é cliente da PrimeMarke? Conte como foi sua experiência.</p>
                <a href="<?= Site::esc(base_url('portal/avaliacao')) ?>" class="inline-flex items-center justify-center gap-2 rounded-full border border-primary/60 px-6 py-3 font-semibold text-primary hover:bg-primary hover:text-white transition-colors"><i class="fa-solid fa-star" aria-hidden="true"></i> Avaliar minha experiência</a>
            </div>
        </div>
    </section>

    <!-- FAQ Accordion -->
    <section id="faq" class="py-24 bg-bgMain border-t border-white/5">
        <div class="container mx-auto px-6 max-w-4xl">
            <div class="text-center mb-16" data-aos="fade-up">
                <h2 class="text-3xl md:text-4xl font-bold">Perguntas Frequentes</h2>
            </div>

            <div class="space-y-4" data-aos="fade-up" data-aos-delay="200">
                <div class="glass border border-white/10 rounded-xl overflow-hidden faq-item">
                    <button
                        class="faq-btn w-full px-6 py-5 text-left flex justify-between items-center font-bold focus:outline-none">
                        Quanto custa um site?
                        <i class="fa-solid fa-chevron-down text-primary transition-transform duration-300"></i>
                    </button>
                    <div class="faq-content hidden px-6 pb-5 text-grayLight text-sm">
                        O valor varia de acordo com a complexidade, número de páginas e funcionalidades exigidas.
                        Oferecemos orçamentos personalizados após entender o seu negócio no briefing.
                    </div>
                </div>
                <div class="glass border border-white/10 rounded-xl overflow-hidden faq-item">
                    <button
                        class="faq-btn w-full px-6 py-5 text-left flex justify-between items-center font-bold focus:outline-none">
                        Quanto tempo leva para ficar pronto?
                        <i class="fa-solid fa-chevron-down text-primary transition-transform duration-300"></i>
                    </button>
                    <div class="faq-content hidden px-6 pb-5 text-grayLight text-sm">
                        Landing Pages levam em média 7 a 14 dias. Sites institucionais completos de 15 a 30 dias. Lojas
                        virtuais podem levar até 45 dias, dependendo do catálogo.
                    </div>
                </div>
                <div class="glass border border-white/10 rounded-xl overflow-hidden faq-item">
                    <button
                        class="faq-btn w-full px-6 py-5 text-left flex justify-between items-center font-bold focus:outline-none">
                        O site é responsivo?
                        <i class="fa-solid fa-chevron-down text-primary transition-transform duration-300"></i>
                    </button>
                    <div class="faq-content hidden px-6 pb-5 text-grayLight text-sm">
                        Sim! 100% dos nossos projetos são desenhados no conceito Mobile-First, garantindo funcionamento
                        perfeito em smartphones, tablets e desktops.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Final -->
    <section id="contato" class="py-24 bg-cover bg-center relative"
        style="background-image: url('https://images.unsplash.com/photo-1451187580459-43490279c0fa?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');">
        <div class="absolute inset-0 bg-primary/90 mix-blend-multiply"></div>
        <div class="absolute inset-0 bg-bgMain/60"></div>
        <div class="container mx-auto px-6 relative z-10 text-center" data-aos="zoom-in">
            <h2 class="text-4xl md:text-5xl font-bold mb-6"><?= Site::html('contact_title') ?></h2>
            <p class="text-lg text-white/80 mb-10 max-w-2xl mx-auto"><?= Site::html('contact_description') ?></p>
            <a href="<?= Site::esc(Site::contactUrl('#contact-form')) ?>"
                class="inline-block bg-white text-darkBlue px-10 py-4 rounded-full font-bold text-lg shadow-[0_0_30px_rgba(255,255,255,0.3)] hover:scale-105 transition-transform duration-300">
                <i class="<?= Site::whatsappUrl()!==''?'fa-brands fa-whatsapp':'fa-solid fa-envelope' ?> mr-2"></i> Solicitar Orçamento Agora
            </a>
            <?php
            $contactFlash = $_SESSION['contact_flash'] ?? null;
            if (!\App\Core\Translation::requested()) unset($_SESSION['contact_flash']);
            ?>
            <?php if ($contactFlash): ?>
                <div role="status" class="max-w-xl mx-auto mt-6 p-4 rounded-xl bg-bgSec/90 border border-white/20 text-white">
                    <?= htmlspecialchars($contactFlash['message'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <form id="contact-form" action="<?= htmlspecialchars(base_url('contato/enviar'), ENT_QUOTES, 'UTF-8') ?>" method="post"
                class="max-w-2xl mx-auto mt-10 p-6 md:p-8 bg-bgSec/90 border border-white/20 rounded-2xl text-left shadow-xl">
                <h3 class="text-2xl font-bold mb-5">Ou solicite seu orçamento pelo formulário</h3>
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\App\Core\Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="hidden" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="grid md:grid-cols-2 gap-4">
                    <label class="block text-sm">Nome *<input required minlength="2" maxlength="120" name="name" autocomplete="name" class="mt-2 w-full p-3 rounded-lg bg-bgMain border border-white/20 text-white"></label>
                    <label class="block text-sm">E-mail *<input required type="email" maxlength="254" name="email" autocomplete="email" class="mt-2 w-full p-3 rounded-lg bg-bgMain border border-white/20 text-white"></label>
                    <label class="block text-sm">WhatsApp<input type="tel" maxlength="35" name="phone" autocomplete="tel" placeholder="+55 (81) 90000-0000" class="mt-2 w-full p-3 rounded-lg bg-bgMain border border-white/20 text-white"></label>
                    <label class="block text-sm">Serviço<select name="service" class="mt-2 w-full p-3 rounded-lg bg-bgMain border border-white/20 text-white"><option value="">Selecione</option><?php foreach(range(1,6) as $n):$serviceName=Site::get('service_'.$n.'_title');?><option value="<?= Site::esc($serviceName) ?>"><?= Site::esc($serviceName) ?></option><?php endforeach;?><option value="Outros">Outros</option></select></label>
                </div>
                <label class="block text-sm mt-4">Descreva seu projeto *<textarea required minlength="10" maxlength="3000" rows="4" name="message" class="mt-2 w-full p-3 rounded-lg bg-bgMain border border-white/20 text-white"></textarea></label>
                <p class="text-xs text-grayLight mt-4">Usaremos seus dados de contato para avaliar e responder à sua solicitação de orçamento.</p>
                <button type="submit" class="mt-5 w-full bg-primary text-white font-bold py-3 rounded-lg hover:bg-lightBlue transition">Enviar solicitação</button>
            </form>
        </div>
    </section>


    <!-- Modal de Projeto -->
    <div id="projectModal"
        class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4 transition-opacity duration-300 opacity-0">
        <!-- Fundo escuro com desfoque -->
        <div class="absolute inset-0 bg-bgMain/90 backdrop-blur-sm modal-overlay"></div>

        <!-- Caixa da Modal -->
        <div
            class="relative w-full max-w-4xl max-h-[90vh] glass-card border border-white/20 rounded-2xl overflow-y-auto transform scale-95 transition-transform duration-300 shadow-2xl z-10 flex flex-col md:flex-row">

            <button
                aria-label="Fechar" class="modal-close absolute top-4 right-4 w-10 h-10 bg-bgMain/80 hover:bg-primary text-white rounded-full flex items-center justify-center transition-colors z-20">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>

            <div class="md:w-1/2 h-64 md:h-auto">
                <img id="modal-img" alt="Imagem do Projeto" class="w-full h-full object-cover" hidden><div id="modal-img-placeholder" class="w-full h-full bg-bgSec flex items-center justify-center text-primary"><i class="fa-solid fa-laptop-code text-6xl"></i></div>
            </div>

            <div class="md:w-1/2 p-8 md:p-10 flex flex-col justify-center">
                <span id="modal-type" translate="no" class="text-primary text-xs font-bold uppercase tracking-wider mb-2"></span>
                <h3 id="modal-title" translate="no" class="text-3xl font-bold mb-4 text-white"></h3>

                <p id="modal-desc" translate="no" class="text-grayLight text-sm leading-relaxed mb-6"></p>

                <h4 class="text-white font-semibold mb-3"><i
                        class="fa-solid fa-microchip text-primary mr-2"></i>Tecnologias Utilizadas:</h4>
                <div id="modal-techs" translate="no" class="flex flex-wrap gap-2 mb-8">
                    <!-- Injetadas via JS -->
                </div>

                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="<?= Site::esc(Site::contactUrl('#contato')) ?>"
                        class="modal-close-link w-full sm:w-auto text-center bg-primary text-white px-8 py-3.5 rounded-full font-bold glow-btn">
                        Quero um projeto parecido
                    </a>

                    <a id="modal-external-link" href="#" target="_blank"
                        class="w-full sm:w-auto text-center glass text-white border border-white/20 hover:border-primary hover:text-primary px-8 py-3.5 rounded-full font-bold transition-all flex items-center justify-center gap-2">
                        Visitar projeto <i class="fa-solid fa-arrow-up-right-from-square text-sm"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php require dirname(__DIR__, 1) . '/components/home/footer.php'; ?>

    <!-- Botão Voltar ao Topo -->
    <button id="backToTop" aria-label="Voltar ao topo"
        class="fixed bottom-6 right-6 w-12 h-12 bg-primary rounded-full text-white shadow-[0_0_15px_rgba(59,130,246,0.6)] flex items-center justify-center opacity-0 pointer-events-none transition-all duration-300 z-50 hover:bg-lightBlue">
        <i class="fa-solid fa-arrow-up"></i>
    </button>

    <!-- Scripts Externos (Bibliotecas e o seu script.js) -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/TextPlugin.min.js"></script>

    <!-- Seu JS Externo -->
    <script src="<?= htmlspecialchars(base_url('public/assets'), ENT_QUOTES, 'UTF-8') ?>/js/script.js"></script>

    <script defer src="<?= htmlspecialchars(base_url('public/assets/js/site-common.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<script defer src="<?= htmlspecialchars(base_url('public/assets/js/blog-list.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>

</html>