<?php
use App\Models\SiteSettings as SiteHeader;
// Cabeçalho único de todas as páginas públicas. As rotas continuam no MVC.
$isHome = ($navPage ?? 'home') === 'home';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$homeLink = static fn(string $anchor = ''): string => $isHome && $anchor !== '' ? '#' . $anchor : base_url() . ($anchor !== '' ? '#' . $anchor : '');
$links = [
    ['Início', $homeLink('inicio')], ['Sobre', $homeLink('sobre')],
    ['Serviços', $homeLink('servicos')], ['Portfólio', $homeLink('portfolio')],
    ['Blog', $isHome ? '#blog' : base_url('blog')],
];
if ($isHome) {
    $links[] = ['Depoimentos', '#depoimentos'];
    $links[] = ['FAQ', '#faq'];
} else {
    $links[] = ['Contato', $homeLink('contato')];
}
$links[]=['Área do cliente',base_url('portal')];
$headerLogo=SiteHeader::image('logo');
$whatsapp=SiteHeader::whatsappUrl();
$contactLink=SiteHeader::contactUrl($homeLink('contato'));
$flags = static function () use ($escape): void { ?>
    <div class="flex items-center gap-1.5 shrink-0" role="group" aria-label="Idioma do site">
        <?php foreach (['pt' => ['br','Português','pt-BR'], 'en' => ['us','English','en']] as $code => [$flag,$label,$lang]): ?>
            <button type="button" class="lang-btn shrink-0 rounded-full border-2 transition-all duration-300 hover:scale-110 <?= $code === 'pt' ? 'border-primary' : 'border-transparent opacity-50 grayscale' ?>"
                data-lang="<?= $escape($code) ?>" title="<?= $escape($label) ?>" aria-label="<?= $escape($label) ?>"
                lang="<?= $escape($lang) ?>" translate="no" aria-pressed="<?= $code === 'pt' ? 'true' : 'false' ?>">
                <img src="https://flagcdn.com/w40/<?= $escape($flag) ?>.png" alt="" class="w-6 h-6 object-cover rounded-full block">
            </button>
        <?php endforeach; ?>
    </div>
<?php }; ?>
<header id="navbar" class="fixed top-0 left-0 w-full z-50 transition-all duration-300 <?= $isHome ? '' : 'bg-bgMain/90 backdrop-blur-xl border-b border-white/5' ?>">
    <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between gap-2 sm:gap-3">
        <a href="<?= $escape($homeLink('inicio')) ?>" class="text-xl sm:text-2xl font-bold flex items-center gap-2 min-w-0 shrink" translate="no">
            <?php if($headerLogo!==''):?><img class="pm-site-logo" src="<?= $escape($headerLogo) ?>" alt="<?= SiteHeader::html('brand_name') ?>"><?php else:?><i class="fa-solid fa-rocket text-primary shrink-0"></i><span class="truncate"><?= SiteHeader::html('brand_name') ?></span><?php endif;?>
        </a>
        <nav class="hidden xl:flex items-center gap-3 text-grayLight text-sm font-medium" aria-label="Navegação principal">
            <?php foreach ($links as [$label, $href]): ?>
                <a href="<?= $escape($href) ?>" class="whitespace-nowrap hover:text-primary transition <?= !$isHome && $label === 'Blog' ? 'text-primary' : '' ?>" <?= !$isHome && $label === 'Blog' ? 'aria-current="page"' : '' ?>><?= $escape($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="hidden xl:flex items-center gap-4 shrink-0">
            <?php $flags(); ?>
            <a href="<?= $escape($contactLink) ?>" class="inline-flex items-center gap-2 bg-primary text-white px-5 py-2.5 rounded-full font-semibold glow-btn text-sm whitespace-nowrap">
                <i class="<?= $whatsapp!==''?'fa-brands fa-whatsapp':'fa-solid fa-comment' ?> text-lg"></i><span><?= $whatsapp!==''?'Falar no WhatsApp':'Fale conosco' ?></span>
            </a>
        </div>
        <div class="xl:hidden flex items-center gap-2 shrink-0">
            <?php $flags(); ?>
            <button id="mobile-menu-btn" type="button" class="w-10 h-10 shrink-0 rounded-lg bg-white/5 border border-white/10 text-white flex items-center justify-center hover:bg-primary transition" aria-controls="mobile-menu" aria-expanded="false" aria-label="Abrir menu">
                <i id="mobile-menu-icon" class="fa-solid fa-bars text-lg" aria-hidden="true"></i>
            </button>
        </div>
    </div>
    <div id="mobile-menu" class="xl:hidden hidden border-t border-white/10 bg-bgMain/95 backdrop-blur-xl">
        <nav class="max-w-7xl mx-auto px-4 py-5 flex flex-col gap-2" aria-label="Menu mobile">
            <?php foreach ($links as [$label, $href]): ?>
                <a href="<?= $escape($href) ?>" class="mobile-menu-link px-4 py-3 rounded-lg hover:bg-white/5 transition <?= !$isHome && $label === 'Blog' ? 'bg-primary/10 text-primary' : 'text-grayLight hover:text-white' ?>"><?= $escape($label) ?></a>
            <?php endforeach; ?>
            <a href="<?= $escape($contactLink) ?>" class="mobile-menu-link mt-2 inline-flex items-center justify-center gap-2 bg-primary text-white px-5 py-3 rounded-full font-semibold glow-btn">
                <i class="<?= $whatsapp!==''?'fa-brands fa-whatsapp':'fa-solid fa-comment' ?>"></i><span><?= $whatsapp!==''?'Falar no WhatsApp':'Fale conosco' ?></span>
            </a>
        </nav>
    </div>
</header>
