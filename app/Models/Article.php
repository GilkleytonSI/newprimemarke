<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\{Database,ImageUpload,AccessDenied};
use PDO;

final class Article {
    public const CATEGORIES = [
        'desenvolvimento'=>'Desenvolvimento Web', 'marketing'=>'Marketing Digital',
        'tecnologia'=>'Tecnologia', 'ia'=>'Inteligência Artificial', 'negocios'=>'Negócios'
    ];
    private static function hydrate(array $row): array {
        $row['published']=(bool)$row['published'];
        $row['featured']=(bool)$row['featured'];
        $row['minutes']=(int)$row['minutes'];
        return $row;
    }
    private function rows(bool $publishedOnly=false): array {
        $sql='SELECT * FROM articles'.($publishedOnly?' WHERE published=1':'').' ORDER BY date DESC, updated_at DESC, id ASC';
        return array_map([self::class,'hydrate'],Database::pdo()->query($sql)->fetchAll());
    }
    public function all(): array { return $this->rows(); }
    public function published(): array { return $this->rows(true); }
    public static function featured(array $published): ?array {
        foreach ($published as $item) if (!empty($item['featured'])) return $item;
        return $published[0] ?? null;
    }
    private function fetch(string $sql,string $key): ?array {
        $s=Database::pdo()->prepare($sql);$s->execute([$key]);$row=$s->fetch();
        return $row?self::hydrate($row):null;
    }
    public function find(string $id): ?array { return $this->fetch('SELECT * FROM articles WHERE id=?',$id); }
    public function findPublished(string $slug): ?array { return $this->fetch('SELECT * FROM articles WHERE slug=? AND published=1',$slug); }
    public static function slug(string $title): string {
        $value = mb_strtolower(trim($title),'UTF-8');
        $value = strtr($value, ['á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n']);
        return trim(substr(preg_replace('/[^a-z0-9]+/','-',$value) ?? '',0,120),'-');
    }
    private static function field(array $input, string $key, int $max, bool $required=true): string {
        $value = $input[$key] ?? '';
        if (!is_string($value)) throw new \InvalidArgumentException('Campo inválido.');
        $value = trim($value);
        if (($required && $value==='') || mb_strlen($value)>$max) throw new \InvalidArgumentException('Confira os campos obrigatórios e os limites de tamanho.');
        return $value;
    }
    public function save(array $input, bool $draftOnly=false): string {
        $title = self::field($input,'title',180);
        $summary = self::field($input,'summary',600);
        $content = self::field($input,'content',40000);
        $category = self::field($input,'category',40);
        $author = self::field($input,'author',100);
        $date = self::field($input,'date',10);
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d',$date);
        if (!$d || $d->format('Y-m-d') !== $date) throw new \InvalidArgumentException('Data inválida.');
        $requestedSlug = self::field($input,'slug',120,false);
        $slug = self::slug($requestedSlug !== '' ? $requestedSlug : $title);
        if ($slug === '') throw new \InvalidArgumentException('Informe um título ou endereço válido.');
        $image = ImageUpload::validateUrl(self::field($input,'image',2048,false));
        $mediaId=(int)($input['media_id']??0);
        $id = self::field($input,'id',60,false);
        if ($id !== '' && !preg_match('/^[a-z0-9-]+$/D',$id)) throw new \InvalidArgumentException('Registro inválido.');
        $new = $id === ''; if ($new) $id=bin2hex(random_bytes(12));
        $published = ($input['published'] ?? false) === true;
        $featured = ($input['featured'] ?? false) === true && $published;
        $minutes = max(1,(int)ceil(preg_match_all('/[\p{L}\p{N}]+/u',$content)/200));
        if ($draftOnly && ($published || !empty($input['featured']))) throw new AccessDenied('Editores só podem salvar rascunhos.');
        Database::write(function(PDO $db) use ($id,$new,$title,$summary,$content,$category,$author,$slug,$date,$image,$published,$featured,$minutes,$requestedSlug,$draftOnly,$mediaId): void {
            $select=$db->prepare('SELECT id, published, created_at, image FROM articles WHERE id=?');
            $select->execute([$id]);$existing=$select->fetch();
            if (!$new && !$existing) throw new \InvalidArgumentException('Artigo não encontrado.');
            if ($draftOnly && $existing && (bool)$existing['published']) throw new AccessDenied('Editores não podem alterar conteúdo publicado.');
            Category::assertExists($db,'article',$category);
            Media::attach($db,$image,$mediaId,$title,$existing['image']??'');
            $check=$db->prepare('SELECT id FROM articles WHERE slug=? AND id<>?');
            $finalSlug=$slug;$check->execute([$finalSlug,$id]);
            if ($check->fetchColumn()!==false) {
                if ($requestedSlug !== '') throw new \InvalidArgumentException('Este endereço já está em uso.');
                $n=2;
                do { $finalSlug=substr($slug,0,115).'-'.$n++;$check->execute([$finalSlug,$id]); } while($check->fetchColumn()!==false);
            }
            if ($featured) $db->exec('UPDATE articles SET featured=0 WHERE featured=1');
            $now=gmdate('c');
            $values=[$finalSlug,$title,$summary,$content,$category,$author,$date,$image,(int)$published,(int)$featured,$minutes,$existing['created_at']??$now,$now];
            if ($new) {
                $stmt=$db->prepare('INSERT INTO articles (slug,title,summary,content,category,author,date,image,published,featured,minutes,created_at,updated_at,id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            } else {
                $stmt=$db->prepare('UPDATE articles SET slug=?,title=?,summary=?,content=?,category=?,author=?,date=?,image=?,published=?,featured=?,minutes=?,created_at=?,updated_at=? WHERE id=?');
            }
            $stmt->execute([...$values,$id]);
        });
        return $id;
    }
    public function toggle(string $id): void {
        Database::write(static function(PDO $db) use ($id): void {
            $stmt=$db->prepare('UPDATE articles SET featured=0, published=1-published, updated_at=? WHERE id=?');
            $stmt->execute([gmdate('c'),$id]);
            if (!$stmt->rowCount()) throw new \InvalidArgumentException('Artigo não encontrado.');
        });
    }
    public function delete(string $id): void {
        Database::write(static function(PDO $db) use ($id): void {
            $stmt=$db->prepare('DELETE FROM articles WHERE id=?');$stmt->execute([$id]);
            if (!$stmt->rowCount()) throw new \InvalidArgumentException('Artigo não encontrado.');
        });
    }
    public static function dateLabel(string $date): string {
        $months=['01'=>'Jan','02'=>'Fev','03'=>'Mar','04'=>'Abr','05'=>'Mai','06'=>'Jun','07'=>'Jul','08'=>'Ago','09'=>'Set','10'=>'Out','11'=>'Nov','12'=>'Dez'];
        return substr($date,8,2).' '.($months[substr($date,5,2)]??'').' '.substr($date,0,4);
    }
    public static function url(array $item): string { return \base_url('artigo?slug='.rawurlencode($item['slug'])); }
}
