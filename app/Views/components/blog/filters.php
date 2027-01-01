<?php
use App\Models\Article;
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
?>
<div class="flex flex-wrap justify-center gap-3 mb-10" data-aos="fade-up" aria-label="Categorias de artigos">
<?php foreach(['all'=>'Todos']+\App\Models\Category::labels('article') as $key=>$label):?>
<button type="button" class="blog-filter-btn <?= $key==='all'?'bg-primary text-white border-primary':'glass text-grayLight border-white/20' ?> border hover:border-primary px-5 py-2.5 rounded-full text-sm font-medium transition" data-blog-filter="<?= $esc($key) ?>" aria-pressed="<?= $key==='all'?'true':'false' ?>"><?= $esc($label) ?></button>
<?php endforeach;?>
</div>
