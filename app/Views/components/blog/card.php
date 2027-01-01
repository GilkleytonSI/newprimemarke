<?php
use App\Models\Article;
use App\Core\ImageUpload;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$large=$large??false;$img=ImageUpload::url((string)($post['image']??''));
$category=\App\Models\Category::labels('article')[$post['category']]??$post['category'];
?>
<article class="blog-post blog-item blog-card glass-card border border-white/10 rounded-2xl overflow-hidden hover-glow transition-all duration-300 group <?= $large?'grid lg:grid-cols-2':'flex flex-col h-full' ?>" data-category="<?= $esc($post['category']) ?>" data-blog-category="<?= $esc($post['category']) ?>" data-title="<?= $esc($post['title']) ?>" data-aos="fade-up">
    <div class="relative overflow-hidden <?= $large?'min-h-[270px] lg:min-h-[420px]':'h-56' ?>">
        <?php if($img!==''):?><img src="<?= $esc($img) ?>" alt="<?= $esc(\App\Models\Media::alt((string)($post['image']??''),$post['title'])) ?>" <?= $large?'':'loading="lazy"' ?> class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
        <?php else:?><div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-darkBlue to-bgSec text-primary"><i class="fa-solid fa-newspaper text-6xl" aria-hidden="true"></i></div><?php endif;?>
        <?php if($large):?><div class="absolute inset-0 bg-gradient-to-t from-bgMain/70 via-transparent to-transparent"></div><span class="absolute top-6 left-6 bg-primary text-white text-xs font-bold uppercase tracking-wider px-4 py-2 rounded-full">Destaque</span><?php endif;?>
    </div>
    <div class="<?= $large?'p-8 md:p-12':'p-7 flex-1' ?> flex flex-col justify-center min-w-0">
        <span class="text-primary text-xs font-bold uppercase tracking-wider mb-4"><?= $esc($category) ?></span>
        <h3 class="<?= $large?'text-2xl md:text-4xl':'text-xl' ?> font-bold mb-4 leading-tight break-words"><?= $esc($post['title']) ?></h3>
        <p class="text-grayLight leading-relaxed mb-6 <?= $large?'':'line-clamp-3 text-sm' ?>"><?= $esc($post['summary']) ?></p>
        <div class="flex flex-wrap items-center gap-4 text-sm text-grayLight mb-6 <?= $large?'':'mt-auto' ?>">
            <span class="inline-flex items-center gap-2"><i class="fa-regular fa-calendar text-primary" aria-hidden="true"></i><?= $esc(Article::dateLabel($post['date'])) ?></span>
            <span class="inline-flex items-center gap-2"><i class="fa-regular fa-clock text-primary" aria-hidden="true"></i><?= (int)$post['minutes'] ?> min de leitura</span>
            <?php if($large):?><span class="inline-flex items-center gap-2" translate="no"><i class="fa-regular fa-user text-primary" aria-hidden="true"></i><?= $esc($post['author']) ?></span><?php endif;?>
        </div>
        <a href="<?= $esc(Article::url($post)) ?>" class="inline-flex items-center gap-2 text-primary font-semibold hover:text-lightBlue transition self-start">Ler artigo <i class="fa-solid fa-arrow-right text-sm"></i></a>
    </div>
</article>
