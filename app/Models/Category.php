<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
use PDO;

final class Category {
    public const KINDS=['article'=>'Blog','project'=>'Portfólio'];
    private static array $labels=[];
    private static function table(string $kind): string {
        if (!isset(self::KINDS[$kind])) throw new \InvalidArgumentException('Tipo de categoria inválido.');
        return $kind==='article'?'articles':'projects';
    }
    public static function labels(string $kind): array {
        self::table($kind);
        if (!isset(self::$labels[$kind])) {
            $stmt=Database::pdo()->prepare('SELECT slug,name FROM categories WHERE kind=? ORDER BY sort_order,name,id');
            $stmt->execute([$kind]);self::$labels[$kind]=$stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        return self::$labels[$kind];
    }
    public static function assertExists(PDO $db,string $kind,string $slug): void {
        self::table($kind);
        $s=$db->prepare('SELECT id FROM categories WHERE kind=? AND slug=?');$s->execute([$kind,$slug]);
        if ($s->fetchColumn()===false) throw new \InvalidArgumentException('Selecione uma categoria cadastrada neste módulo.');
    }
    public function all(string $kind): array {
        $table=self::table($kind);
        $stmt=Database::pdo()->prepare("SELECT c.*, (SELECT COUNT(*) FROM $table t WHERE BINARY t.category=BINARY c.slug) AS usage_count FROM categories c WHERE c.kind=? ORDER BY c.sort_order,c.name,c.id");
        $stmt->execute([$kind]);return $stmt->fetchAll();
    }
    public function find(int $id): ?array {
        $stmt=Database::pdo()->prepare('SELECT * FROM categories WHERE id=?');$stmt->execute([$id]);return $stmt->fetch()?:null;
    }
    public function save(array $input): int {
        $id=(int)($input['id']??0);
        $kind=(string)($input['kind']??'');self::table($kind);
        $name=trim((string)($input['name']??''));
        $order=(string)($input['sort_order']??'');
        if ($name===''||mb_strlen($name)>100||!preg_match('/^[0-9]{1,5}$/D',$order)) throw new \InvalidArgumentException('Informe um nome de até 100 caracteres e uma ordem entre 0 e 99999.');
        $slug=trim((string)($input['slug']??''));
        if (!$id) {
            if ($slug==='') $slug=rtrim(substr(Article::slug($name),0,40),'-');
            if ($slug==='all'||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)||strlen($slug)>40) throw new \InvalidArgumentException('Use um identificador de até 40 caracteres, com letras minúsculas, números e hífens, diferente de “all”.');
        }
        $result=Database::write(static function(PDO $db)use($id,$kind,$name,$order,$slug):int{
            if ($id) {
                $s=$db->prepare('SELECT kind FROM categories WHERE id=?');$s->execute([$id]);
                if ($s->fetchColumn()!==$kind) throw new \InvalidArgumentException('Categoria não encontrada.');
            }
            $s=$db->prepare('SELECT id FROM categories WHERE kind=? AND name=? AND id<>?');$s->execute([$kind,$name,$id]);
            if ($s->fetchColumn()!==false) throw new \InvalidArgumentException('Já existe uma categoria com esse nome neste módulo.');
            if ($id) {
                $s=$db->prepare('UPDATE categories SET name=?,sort_order=? WHERE id=?');$s->execute([$name,(int)$order,$id]);
                return $id;
            }
            $s=$db->prepare('SELECT id FROM categories WHERE kind=? AND slug=?');$s->execute([$kind,$slug]);
            if ($s->fetchColumn()!==false) throw new \InvalidArgumentException('Esse identificador já está em uso. Informe outro.');
            $s=$db->prepare('INSERT INTO categories (kind,slug,name,sort_order) VALUES (?,?,?,?)');$s->execute([$kind,$slug,$name,(int)$order]);
            return (int)$db->lastInsertId();
        });
        self::$labels=[];return $result;
    }
    public function delete(int $id): void {
        Database::write(static function(PDO $db)use($id):void{
            $s=$db->prepare('SELECT kind,slug FROM categories WHERE id=?');$s->execute([$id]);$row=$s->fetch();
            if (!$row) throw new \InvalidArgumentException('Categoria não encontrada.');
            $table=self::table($row['kind']);
            $s=$db->prepare("SELECT COUNT(*) FROM $table WHERE BINARY category=BINARY ?");$s->execute([$row['slug']]);
            if ((int)$s->fetchColumn()>0) throw new \InvalidArgumentException('Categoria em uso. Reclassifique os artigos ou projetos antes de excluir.');
            $s=$db->prepare('DELETE FROM categories WHERE id=?');$s->execute([$id]);
        });
        self::$labels=[];
    }
}
