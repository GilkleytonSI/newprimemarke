<?php
use App\Models\SiteSettings as SiteFooter;
$footerEsc=static fn(string $v):string=>SiteFooter::esc($v);
$footerLogo=SiteFooter::image('logo');
$footerHome=base_url();
$footerName=SiteFooter::get('brand_name');
?>
<footer class="bg-bgSec pt-16 pb-8 border-t border-white/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 grid md:grid-cols-4 gap-12 mb-12">
        <div class="min-w-0">
            <a href="<?= $footerEsc($footerHome) ?>" class="text-2xl font-bold flex items-center gap-2 mb-6 min-w-0" translate="no">
                <?php if($footerLogo!==''):?><img class="pm-site-logo pm-footer-logo" src="<?= $footerEsc($footerLogo) ?>" alt="<?= $footerEsc($footerName) ?>"><?php else:?><i class="fa-solid fa-rocket text-primary"></i><span class="break-words"><?= $footerEsc($footerName) ?></span><?php endif;?>
            </a>
            <p class="text-grayLight text-sm mb-6"><?= SiteFooter::html('footer_description') ?></p>
            <div class="flex gap-3 flex-wrap" aria-label="Redes sociais e canais de atendimento">
                <?php foreach(SiteFooter::socials() as [$label,$icon,$url]):?>
                <a href="<?= $footerEsc($url) ?>" <?= str_starts_with($url,'mailto:')?'':'target="_blank" rel="noopener noreferrer"' ?> title="<?= $footerEsc($label) ?>" aria-label="<?= $footerEsc($label) ?>" class="w-10 h-10 rounded-full bg-white/5 flex items-center justify-center hover:bg-primary transition"><i class="<?= $footerEsc($icon) ?>" aria-hidden="true"></i></a>
                <?php endforeach;?>
            </div>
        </div>
        <div><h4 class="font-bold text-lg mb-6">Serviços</h4><ul class="space-y-3 text-sm text-grayLight">
            <?php foreach([1,2,3,4,5] as $i):?><li><a href="<?= $footerEsc($footerHome.'#servicos') ?>" class="hover:text-primary transition"><?= SiteFooter::html('service_'.$i.'_title') ?></a></li><?php endforeach;?>
        </ul></div>
        <div><h4 class="font-bold text-lg mb-6">Links Rápidos</h4><ul class="space-y-3 text-sm text-grayLight">
            <li><a href="<?= $footerEsc($footerHome.'#sobre') ?>" class="hover:text-primary transition">Sobre Nós</a></li>
            <li><a href="<?= $footerEsc($footerHome.'#portfolio') ?>" class="hover:text-primary transition">Portfólio</a></li>
            <li><a href="<?= $footerEsc(base_url('blog')) ?>" class="hover:text-primary transition">Blog</a></li>
            <li><a href="<?= $footerEsc($footerHome.'#contato') ?>" class="hover:text-primary transition">Contato</a></li>
        </ul></div>
        <div class="min-w-0"><h4 class="font-bold text-lg mb-6">Contato</h4>
            <ul class="space-y-3 text-sm text-grayLight">
                <?php if(SiteFooter::get('contact_phone')!==''):?><li><a class="flex items-start gap-3 hover:text-primary transition" href="<?= $footerEsc(SiteFooter::phoneUrl()) ?>"><i class="fa-solid fa-phone text-primary mt-1 shrink-0"></i><span class="break-all" translate="no"><?= SiteFooter::html('contact_phone') ?></span></a></li><?php endif;?>
                <?php if(SiteFooter::whatsappUrl()!==''):?><li><a class="flex items-start gap-3 hover:text-primary transition" href="<?= $footerEsc(SiteFooter::whatsappUrl()) ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-whatsapp text-primary mt-1 shrink-0"></i><span>WhatsApp · <span translate="no">+<?= SiteFooter::html('whatsapp_number') ?></span></span></a></li><?php endif;?>
                <?php if(SiteFooter::get('contact_email')!==''):?><li><a class="flex items-start gap-3 hover:text-primary transition" href="<?= $footerEsc(SiteFooter::emailUrl()) ?>"><i class="fa-solid fa-envelope text-primary mt-1 shrink-0"></i><span class="break-all" translate="no"><?= SiteFooter::html('contact_email') ?></span></a></li><?php endif;?>
                <?php if(SiteFooter::get('contact_location')!==''):?><li class="flex items-start gap-3"><i class="fa-solid fa-location-dot text-primary mt-1 shrink-0"></i><span class="break-words"><?= SiteFooter::html('contact_location') ?></span></li><?php endif;?>
                <?php if(SiteFooter::get('contact_hours')!==''):?><li class="flex items-start gap-3"><i class="fa-regular fa-clock text-primary mt-1 shrink-0"></i><span><?= SiteFooter::html('contact_hours') ?></span></li><?php endif;?>
                <?php if(!SiteFooter::get('contact_email')&&!SiteFooter::get('contact_phone')&&!SiteFooter::whatsappUrl()):?><li><a href="<?= $footerEsc($footerHome.'#contato') ?>" class="hover:text-primary transition">Formulário de contato</a></li><?php endif;?>
            </ul>
        </div>
    </div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-8 border-t border-white/10 text-center text-sm text-grayLight"><p>&copy; <?= date('Y') ?> <span translate="no"><?= $footerEsc($footerName) ?></span>. Todos os direitos reservados.</p></div>
</footer>
