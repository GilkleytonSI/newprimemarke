<?php
declare(strict_types=1);
namespace App\Core;

/** Limited plain-text formatting. All author-entered text is escaped. */
final class ArticleText {
    public static function render(string $content): array {
        $esc=static fn(string $s)=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $lines=preg_split('/\R/u',trim($content)) ?: [];
        $html=[];$toc=[];$paragraph=[];$list=[];$index=0;
        $flushParagraph=static function() use (&$html,&$paragraph,$esc):void {
            if($paragraph){$html[]='<p>'.$esc(implode(' ',$paragraph)).'</p>';$paragraph=[];}
        };
        $flushList=static function()use(&$html,&$list,$esc):void {
            if($list){$html[]='<ul>'.implode('',array_map(static fn($v)=>'<li>'.$esc($v).'</li>',$list)).'</ul>';$list=[];}
        };
        foreach($lines as $line){
            $line=trim($line);
            if($line===''){$flushParagraph();$flushList();continue;}
            if(preg_match('/^(#{2,3})\s+(.+)$/u',$line,$m)){
                $flushParagraph();$flushList();$id='sec-'.(++$index);$tag=strlen($m[1])===2?'h2':'h3';
                $html[]='<'.$tag.' id="'.$id.'">'.$esc($m[2]).'</'.$tag.'>';
                if($tag==='h2')$toc[]=['id'=>$id,'title'=>$m[2]];
            }elseif(preg_match('/^-\s+(.+)$/u',$line,$m)){$flushParagraph();$list[]=$m[1];}
            elseif(preg_match('/^>\s+(.+)$/u',$line,$m)){$flushParagraph();$flushList();$html[]='<blockquote>'.$esc($m[1]).'</blockquote>';}
            else{$flushList();$paragraph[]=$line;}
        }
        $flushParagraph();$flushList();
        return ['html'=>implode("\n",$html),'toc'=>$toc];
    }
}
