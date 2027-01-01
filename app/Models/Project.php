<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\{Database,ImageUpload,AccessDenied};
use PDO;

final class Project {
    public const CATEGORIES = ['sites'=>'Sites','landing-pages'=>'Landing Pages','lojas'=>'Lojas Virtuais','catalogos'=>'Catálogos','pagina-links'=>'Página de Links'];
    private static function hydrate(array $row): array {
        $row['published']=(bool)$row['published'];
        $row['order']=(int)$row['sort_order'];unset($row['sort_order']);
        $row['technologies']=json_decode($row['technologies'],true,512,JSON_THROW_ON_ERROR);
        return $row;
    }
    private function rows(bool $publishedOnly=false): array {
        $sql='SELECT * FROM projects'.($publishedOnly?' WHERE published=1':'').' ORDER BY sort_order ASC, id ASC';
        return array_map([self::class,'hydrate'],Database::pdo()->query($sql)->fetchAll());
    }
    public function all(): array { return $this->rows(); }
    public function published(): array { return $this->rows(true); }
    public function find(string $id): ?array {
        $stmt=Database::pdo()->prepare('SELECT * FROM projects WHERE id=?');$stmt->execute([$id]);$row=$stmt->fetch();
        return $row?self::hydrate($row):null;
    }
    public function save(array $input, bool $draftOnly=false): string {
        $item=$this->validate($input); $new=empty($input['id']);$mediaId=(int)($input['media_id']??0);
        if ($draftOnly && $item['published']) throw new AccessDenied('Editores só podem salvar rascunhos.');
        Database::write(static function(PDO $db) use ($item,$new,$draftOnly,$mediaId): void {
            $select=$db->prepare('SELECT published,image FROM projects WHERE id=?');$select->execute([$item['id']]);$existing=$select->fetch();
            if (!$new && !$existing) throw new \InvalidArgumentException('Projeto não encontrado.');
            if ($draftOnly && $existing && (bool)$existing['published']) throw new AccessDenied('Editores não podem alterar conteúdo publicado.');
            Category::assertExists($db,'project',$item['category']);
            Media::attach($db,$item['image'],$mediaId,$item['title'],$existing['image']??'');
            $values=[$item['title'],$item['description'],$item['category'],$item['type'],$item['image'],json_encode($item['technologies'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$item['link'],(int)$item['published'],$item['order'],$item['id']];
            if ($new) $stmt=$db->prepare('INSERT INTO projects (title,description,category,type,image,technologies,link,published,sort_order,id) VALUES (?,?,?,?,?,?,?,?,?,?)');
            else $stmt=$db->prepare('UPDATE projects SET title=?,description=?,category=?,type=?,image=?,technologies=?,link=?,published=?,sort_order=? WHERE id=?');
            $stmt->execute($values);
        });
        return $item['id'];
    }
    public function delete(string $id): void {
        Database::write(static function(PDO $db) use($id): void {
            $stmt=$db->prepare('DELETE FROM projects WHERE id=?');$stmt->execute([$id]);
            if (!$stmt->rowCount()) throw new \InvalidArgumentException('Projeto não encontrado.');
        });
    }
    public function toggle(string $id): void {
        Database::write(static function(PDO $db) use($id): void {
            $stmt=$db->prepare('UPDATE projects SET published=1-published WHERE id=?');$stmt->execute([$id]);
            if (!$stmt->rowCount()) throw new \InvalidArgumentException('Projeto não encontrado.');
        });
    }
    private function validate(array $input): array {
        $title=trim((string)($input['title']??'')); $description=trim((string)($input['description']??'')); $category=(string)($input['category']??'');
        if ($title===''||mb_strlen($title)>120||$description===''||mb_strlen($description)>2000||!preg_match('/^[a-z0-9-]{1,40}$/D',$category)) throw new \InvalidArgumentException('Título, descrição ou categoria inválidos.');
        $id=(string)($input['id']??'');
        if($id!==''&&!preg_match('/^[a-z0-9-]{1,60}$/D',$id)) throw new \InvalidArgumentException('Registro inválido.');
        $type=trim((string)($input['type']??''))?:(Category::labels('project')[$category]??$category);
        if(mb_strlen($type)>100) throw new \InvalidArgumentException('Tipo de projeto deve ter até 100 caracteres.');
        $tech=$input['technologies']??[];
        if(is_string($tech))$tech=explode(',',$tech);
        if(!is_array($tech))throw new \InvalidArgumentException('Tecnologias inválidas.');
        $tech=array_slice(array_values(array_unique(array_filter(array_map(static fn($v)=>mb_substr(trim((string)$v),0,70),$tech)))),0,20);
        return ['id'=>$id?:bin2hex(random_bytes(8)),'title'=>$title,'description'=>$description,'category'=>$category,'type'=>$type,
            'image'=>ImageUpload::validateUrl((string)($input['image']??'')),'technologies'=>$tech,
            'link'=>ImageUpload::validateUrl((string)($input['link']??''),false),'published'=>($input['published']??false)===true,
            'order'=>min(99999,max(0,(int)($input['order']??999)))];
    }
}
