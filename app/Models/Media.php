<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\{Database,ImageUpload};
use PDO;

final class Media {
    private static array $altCache=[];
    private const USAGE_SQL="(SELECT COUNT(*) FROM articles a WHERE BINARY a.image=BINARY m.path) AS articles_count, (SELECT COUNT(*) FROM projects p WHERE BINARY p.image=BINARY m.path) AS projects_count, (SELECT COUNT(*) FROM site_settings s WHERE s.setting_key IN ('logo','favicon','about_image','seo_image') AND BINARY s.setting_value=BINARY m.path) AS settings_count";
    private static function text(string $value,int $max,bool $required=false): string {
        $value=trim($value);
        if (($required&&$value==='')||mb_strlen($value)>$max) throw new \InvalidArgumentException('Confira o título e os limites de texto da mídia.');
        return $value;
    }
    /** Optional local metadata. Never fetch a remote URL on the server. */
    private static function metadata(string $path): array {
        if (!str_starts_with($path,'public/assets/img/')) return ['external',null,null,null,null];
        $root=realpath(dirname(__DIR__,2).'/public/assets/img');
        $file=realpath(dirname(__DIR__,2).'/'.$path);
        if (!$root||!$file||!str_starts_with($file,$root.DIRECTORY_SEPARATOR)||!is_file($file)) return ['local',null,null,null,null];
        $info=@getimagesize($file);$size=@filesize($file);
        if (!$info||!in_array($info['mime']??'',['image/jpeg','image/png','image/webp'],true)||$size===false) return ['local',null,null,null,null];
        return ['local',$info['mime'],(int)$size,(int)$info[0],(int)$info[1]];
    }
    /** Reuse by exact path; caller must hold the CMS write lock. */
    public static function register(PDO $db,string $path,string $title='',string $alt='',bool $requireAvailable=true): ?int {
        $path=ImageUpload::validateUrl($path);
        if ($path==='') return null;
        $key=hash('sha256',$path);
        $s=$db->prepare('SELECT id,path FROM media WHERE path_hash=?');$s->execute([$key]);$old=$s->fetch();
        [$source,$mime,$bytes,$width,$height]=self::metadata($path);
        if ($requireAvailable && $source==='local' && $mime===null) throw new \InvalidArgumentException('O arquivo local não está disponível. Selecione outra imagem.');
        if ($old) {
            if ($old['path']!==$path) throw new \RuntimeException('Conflito de identificador de mídia.');
            return (int)$old['id'];
        }
        $title=trim($title);
        if ($title==='') {
            $part=parse_url($path,PHP_URL_PATH);
            $title=is_string($part)?basename($part):'';
            if ($title==='') $title='Imagem';
        }
        $title=mb_substr($title,0,160);$alt=mb_substr(trim($alt),0,255);
        $s=$db->prepare('INSERT INTO media (path,path_hash,source,title,alt_text,mime,size_bytes,width,height) VALUES (?,?,?,?,?,?,?,?,?)');
        $s->execute([$path,$key,$source,$title,$alt,$mime,$bytes,$width,$height]);
        return (int)$db->lastInsertId();
    }
    /** Reject a library selection that was deleted or changed before saving the content. */
    public static function attach(PDO $db,string $path,int $selectedId,string $title,string $previous=''): void {
        if ($selectedId>0) {
            $s=$db->prepare('SELECT path FROM media WHERE id=?');$s->execute([$selectedId]);
            if ($s->fetchColumn()!==$path) throw new \InvalidArgumentException('A imagem escolhida não está mais disponível na biblioteca.');
        }
        self::register($db,$path,$title,'',$path!==$previous||$selectedId>0);
    }
    public function find(int $id): ?array {
        $s=Database::pdo()->prepare('SELECT m.*, '.self::USAGE_SQL.' FROM media m WHERE m.id=?');$s->execute([$id]);return $s->fetch()?:null;
    }
    public function options(): array {
        return Database::pdo()->query('SELECT id,path,title,source,alt_text FROM media ORDER BY created_at DESC,id DESC')->fetchAll();
    }
    public function page(string $q,string $source,int $page,int $limit=18): array {
        $where=[];$params=[];
        if ($q!=='') { $where[]='(LOCATE(?,m.title)>0 OR LOCATE(?,m.path)>0 OR LOCATE(?,m.alt_text)>0)';$params=[$q,$q,$q]; }
        if (in_array($source,['local','external'],true)) { $where[]='m.source=?';$params[]=$source; }
        $filter=$where?' WHERE '.implode(' AND ',$where):'';
        $db=Database::pdo();
        $s=$db->prepare('SELECT COUNT(*) FROM media m'.$filter);$s->execute($params);$total=(int)$s->fetchColumn();
        $pages=max(1,(int)ceil($total/$limit));$page=min($pages,max(1,$page));$offset=($page-1)*$limit;
        $s=$db->prepare('SELECT m.*, '.self::USAGE_SQL.' FROM media m'.$filter.' ORDER BY m.created_at DESC,m.id DESC LIMIT '.(int)$limit.' OFFSET '.(int)$offset);$s->execute($params);
        return ['items'=>$s->fetchAll(),'total'=>$total,'pages'=>$pages,'page'=>$page];
    }
    public static function alt(string $path,string $fallback): string {
        if ($path==='') return $fallback;
        $key=hash('sha256',$path);
        if (!array_key_exists($key,self::$altCache)) {
            $s=Database::pdo()->prepare('SELECT alt_text FROM media WHERE path_hash=?');$s->execute([$key]);
            self::$altCache[$key]=(string)$s->fetchColumn();
        }
        return self::$altCache[$key]!==''?self::$altCache[$key]:$fallback;
    }
    public function add(string $path,string $title,string $alt): int {
        $title=self::text($title,160,true);$alt=self::text($alt,255);
        if (trim($path)==='') throw new \InvalidArgumentException('Selecione um arquivo ou informe uma URL.');
        return Database::write(static function(PDO $db)use($path,$title,$alt):int{
            return self::register($db,$path,$title,$alt);
        });
    }
    public function edit(int $id,string $title,string $alt): void {
        $title=self::text($title,160,true);$alt=self::text($alt,255);
        Database::write(static function(PDO $db)use($id,$title,$alt):void{
            $s=$db->prepare('SELECT id FROM media WHERE id=?');$s->execute([$id]);
            if ($s->fetchColumn()===false) throw new \InvalidArgumentException('Mídia não encontrada.');
            $s=$db->prepare('UPDATE media SET title=?,alt_text=? WHERE id=?');$s->execute([$title,$alt,$id]);
        });
    }
    /** Remove only the library entry. Keep files on disk and never touch remote files. */
    public function delete(int $id): void {
        Database::write(static function(PDO $db)use($id):void{
            $s=$db->prepare('SELECT path FROM media WHERE id=?');$s->execute([$id]);$path=$s->fetchColumn();
            if ($path===false) throw new \InvalidArgumentException('Mídia não encontrada.');
            foreach (['articles','projects'] as $table) {
                $s=$db->prepare("SELECT COUNT(*) FROM $table WHERE BINARY image=BINARY ?");$s->execute([$path]);
                if ((int)$s->fetchColumn()>0) throw new \InvalidArgumentException('Mídia em uso. Remova ou substitua a imagem nos conteúdos antes de excluir.');
            }
            $s=$db->prepare("SELECT COUNT(*) FROM site_settings WHERE setting_key IN ('logo','favicon','about_image','seo_image') AND BINARY setting_value=BINARY ?");$s->execute([$path]);
            if ((int)$s->fetchColumn()>0) throw new \InvalidArgumentException('Mídia em uso nas configurações do site. Substitua ou remova a imagem nessas configurações.');
            $s=$db->prepare('DELETE FROM media WHERE id=?');$s->execute([$id]);
        });
    }
}
