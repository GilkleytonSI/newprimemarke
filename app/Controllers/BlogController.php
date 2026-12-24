<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{View,ArticleText};
use App\Models\Article;
final class BlogController {
    public function index(): void {
        $articles=(new Article())->published();
        View::render('blog/index',['articles'=>$articles,'featured'=>Article::featured($articles)]);
    }
    public function show(): void {
        $repo=new Article();
        $slug=$_GET['slug']??null;
        $articles=$repo->published();
        // Keep the old /artigo URL functional, without exposing drafts.
        $article=$slug===null?Article::featured($articles):(is_string($slug)?$repo->findPublished($slug):null);
        if(!$article){http_response_code(404);View::render('errors/404');return;}
        $others=array_values(array_filter($articles,static fn($a)=>$a['id']!==$article['id']));
        usort($others,static fn($a,$b)=>(int)($b['category']===$article['category'])<=>(int)($a['category']===$article['category']) ?: strcmp($b['date'],$a['date']));
        View::render('blog/show',['article'=>$article,'formatted'=>ArticleText::render($article['content']),'related'=>array_slice($others,0,3)]);
    }
}
