<?php
use App\Models\SiteSettings as SiteSeo;
$seoPage=$seoPage??'home';
$name=SiteSeo::get('brand_name');
$route='';$ogType='website';
$defaultImage=SiteSeo::get('seo_image');$image=$defaultImage;
if($seoPage==='article'){
    $seoTitle=$article['title'].' | '.$name;
    $description=$article['summary'];
    $ogTitle=$article['title'];$ogDescription=$description;$ogType='article';
    $route='artigo?slug='.rawurlencode($article['slug']);
    $image=SiteSeo::absoluteImage((string)($article['image']??''))!==''?(string)$article['image']:$defaultImage;
}elseif($seoPage==='blog'){
    $seoTitle=SiteSeo::get('seo_blog_title')?:'Blog | '.$name;
    $description=SiteSeo::get('seo_blog_description');
    $ogTitle=$seoTitle;$ogDescription=$description;$route='blog';
}else{
    $seoTitle=SiteSeo::get('seo_home_title')?:$name;
    $description=SiteSeo::get('seo_home_description');
    $ogTitle=SiteSeo::get('seo_og_title')?:$seoTitle;
    $ogDescription=SiteSeo::get('seo_og_description')?:$description;
}
$canonical=SiteSeo::canonical($route);
$shareImage=SiteSeo::absoluteImage($image);
$icon=SiteSeo::image('favicon')?:SiteSeo::image('logo');
?>
<title><?= SiteSeo::esc($seoTitle) ?></title>
<meta name="description" content="<?= SiteSeo::esc($description) ?>">
<meta name="robots" content="<?= SiteSeo::get('robots_index')==='1'?'index, follow':'noindex, follow' ?>">
<meta property="og:title" content="<?= SiteSeo::esc($ogTitle) ?>">
<meta property="og:description" content="<?= SiteSeo::esc($ogDescription) ?>">
<meta property="og:type" content="<?= SiteSeo::esc($ogType) ?>">
<meta property="og:site_name" content="<?= SiteSeo::esc($name) ?>" translate="no">
<?php if($canonical!==''):?><link rel="canonical" href="<?= SiteSeo::esc($canonical) ?>"><meta property="og:url" content="<?= SiteSeo::esc($canonical) ?>"><?php endif;?>
<?php if($shareImage!==''):?><meta property="og:image" content="<?= SiteSeo::esc($shareImage) ?>"><?php endif;?>
<?php if($icon!==''):?><link rel="icon" href="<?= SiteSeo::esc($icon) ?>"><?php endif;?>
