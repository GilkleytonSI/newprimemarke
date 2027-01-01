<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\View;
use App\Models\{Article,Project,Testimonial};
final class HomeController {
    public function index(): void {
        $articles=(new Article())->published();
        $featured=Article::featured($articles);
        $recent=array_values(array_filter($articles,static fn($a)=>$featured===null||$a['id']!==$featured['id']));
        View::render('home/index',['projects'=>(new Project())->published(),'featured'=>$featured,'articles'=>array_slice($recent,0,6),'testimonials'=>Testimonial::publicRows()]);
    }
}
