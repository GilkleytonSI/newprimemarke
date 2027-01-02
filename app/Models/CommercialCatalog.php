<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use PDO;
use InvalidArgumentException;

final class CommercialCatalog {
    public const KINDS=['service'=>'Serviço','package'=>'Pacote','addon'=>'Adicional'];
    public const UNITS=['project'=>'Por projeto','unit'=>'Por unidade','hour'=>'Por hora','month'=>'Por mês','quarter'=>'Por trimestre','semester'=>'Por semestre','year'=>'Por ano'];
    public const STATUSES=['active'=>'Ativo','archived'=>'Arquivado'];
    public const LIMIT=100000000; // centavos; mesmo limite unitário das propostas.
    private const FROM='commercial_catalog i LEFT JOIN commercial_categories c ON c.id=i.category_id';
    private const SELECTABLE="i.active=1 AND (i.category_id IS NULL OR c.active=1)";
    public static function ref(int $id):string{return 'CAT-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
    public static function id(string $raw):int{return preg_match('/^[1-9][0-9]{0,17}$/D',$raw)?(int)$raw:0;}
    private static function rows(string $sql,array $args=[]):array{$s=Database::pdo()->prepare($sql);$s->execute($args);return $s->fetchAll();}
    private static function exec(PDO $db,string $sql,array $args=[]):void{$s=$db->prepare($sql);$s->execute($args);}
    private static function actor():array{return Client::actor('commercial.manage');}
    private static function choice(array $d,string $key,array $choices):string{
        $v=Client::field($d,$key,32,true);if(!isset($choices[$v]))throw new InvalidArgumentException('Selecione uma opção válida.');return $v;
    }
    public static function margin(int $price,int $cost):?float{return $price>0?100*($price-$cost)/$price:null;}
    public static function suggest(int $cost,string $target):int{
        if($cost<0||$cost>self::LIMIT)throw new InvalidArgumentException('Custo inválido.');
        $basis=Proposal::number($target,9999);
        $den=10000-$basis;$n=intdiv($cost*10000+$den-1,$den);
        if($n>self::LIMIT)throw new InvalidArgumentException('Preço sugerido acima do limite por unidade.');
        return $n;
    }
    public static function lineDescription(string $description,string $billing):string{
        if(!isset(self::UNITS[$billing]))throw new InvalidArgumentException('Unidade comercial inválida.');
        $marker='Unidade comercial: '.self::UNITS[$billing].'.';
        $description=trim($description);
        if(!str_ends_with($description,$marker))$description=($description===''?'':$description."\n").$marker;
        if(mb_strlen($description)>600)throw new InvalidArgumentException('Descrição do item muito longa após incluir a unidade comercial. Reduza o texto.');
        return $description;
    }
    public static function categories(bool $onlyActive=false):array{
        return self::rows('SELECT id,name,active,revision FROM commercial_categories'.($onlyActive?' WHERE active=1':'').' ORDER BY name,id');
    }
    public static function category(int $id):?array{return self::rows('SELECT id,name,active,revision FROM commercial_categories WHERE id=?',[$id])[0]??null;}
    public static function categoryListing(string $q,int $page):array{
        $w=[];$args=[];if($q!==''){$w[]="name LIKE ? ESCAPE '!'";$args[]=Client::like($q);}
        return Client::paginate('commercial_categories','*',$w,$args,$page,'active DESC,name,id');
    }
    public static function saveCategory(int $id,int $rev,array $d):int{
        $name=Client::field($d,'name',100,true);$status=self::choice($d,'status',self::STATUSES);$active=$status==='active'?1:0;
        return Database::write(static function(PDO $db)use($id,$rev,$name,$active):int{
            self::actor();$old=$id?self::category($id):null;
            if($id&&(!$old||(int)$old['revision']!==$rev))throw new InvalidArgumentException('Categoria alterada. Recarregue a página.');
            if(self::rows('SELECT id FROM commercial_categories WHERE name=? AND id<>?',[$name,$id]))throw new InvalidArgumentException('Já existe uma categoria com esse nome.');
            if(!$active&&$id&&self::rows('SELECT id FROM commercial_catalog WHERE category_id=? AND active=1 LIMIT 1',[$id]))throw new InvalidArgumentException('Arquive ou mova os itens ativos desta categoria antes de arquivá-la.');
            if($id){self::exec($db,'UPDATE commercial_categories SET name=?,active=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?',[$name,$active,$id]);return $id;}
            self::exec($db,'INSERT INTO commercial_categories(name,active) VALUES (?,?)',[$name,$active]);return (int)$db->lastInsertId();
        });
    }
    public static function defaults():array{return ['id'=>0,'revision'=>0,'request_key'=>bin2hex(random_bytes(32)),'category_id'=>null,'kind'=>'service','title'=>'','description'=>'','billing_unit'=>'project','price_cents'=>0,'cost_cents'=>0,'internal_notes'=>'','active'=>1];}
    public static function find(int $id):?array{
        return self::rows('SELECT i.*,c.name category_name,c.active category_active FROM '.self::FROM.' WHERE i.id=?',[$id])[0]??null;
    }
    private static function filters(array $f,bool $selectable=false):array{
        $w=[];$args=[];
        if($selectable)$w[]=self::SELECTABLE;
        elseif(isset(self::STATUSES[$f['status']??''])){$w[]='i.active=?';$args[]=$f['status']==='active'?1:0;}
        if(isset(self::KINDS[$f['kind']??''])){$w[]='i.kind=?';$args[]=$f['kind'];}
        if(isset(self::UNITS[$f['billing_unit']??''])){$w[]='i.billing_unit=?';$args[]=$f['billing_unit'];}
        if(!empty($f['category_id'])){$w[]='i.category_id=?';$args[]=(int)$f['category_id'];}
        if(!empty($f['q'])){
            $like=Client::like($f['q']);$w[]="(i.title LIKE ? ESCAPE '!' OR i.description LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR i.id=?)";
            $id=self::id(ltrim(preg_replace('/^CAT-/i','',$f['q']),'0'));
            array_push($args,$like,$like,$like,$id);
        }
        return [$w,$args];
    }
    public static function listing(array $f,int $page,bool $selectable=false):array{
        [$w,$args]=self::filters($f,$selectable);
        $fields=$selectable?'i.id,i.revision,i.title,i.description,i.kind,i.billing_unit,i.price_cents,i.cost_cents,c.name category_name':'i.*,c.name category_name';
        return Client::paginate(self::FROM,$fields,$w,$args,$page,'i.active DESC,i.title,i.id');
    }
    public static function stats():array{
        $out=['active'=>0,'service'=>0,'package'=>0,'addon'=>0,'archived'=>0,'below_cost'=>0];
        foreach(self::rows('SELECT kind,active,COUNT(*) n,SUM(CASE WHEN price_cents<cost_cents THEN 1 ELSE 0 END) below_cost FROM commercial_catalog GROUP BY kind,active') as $r){
            if($r['active']){$out['active']+=(int)$r['n'];$out[$r['kind']]+=(int)$r['n'];$out['below_cost']+=(int)$r['below_cost'];}
            else $out['archived']+=(int)$r['n'];
        }
        return $out;
    }
    public static function history(int $id,int $page):array{
        return Client::paginate('commercial_catalog_history','*',['catalog_id=?'],[$id],$page,'id DESC');
    }
    public static function uses(int $id,int $page):array{
        return Client::paginate('proposal_catalog_links l JOIN proposal_items i ON i.id=l.proposal_item_id JOIN proposals p ON p.id=i.proposal_id','p.id proposal_id,p.title,p.status,i.title item_title,i.quantity,i.unit_cents,i.total_cents,l.reference_price_cents,l.catalog_revision',['l.catalog_id=?'],[$id],$page,'p.id DESC,i.id');
    }
    public static function save(int $id,int $rev,array $d):int{
        $title=Client::field($d,'title',120,true);$desc=Client::field($d,'description',500,false,true);
        $kind=self::choice($d,'kind',self::KINDS);$billing=self::choice($d,'billing_unit',self::UNITS);
        $price=Proposal::number(Client::field($d,'price',18,true),self::LIMIT);$cost=Proposal::number(Client::field($d,'cost',18,true),self::LIMIT);
        $cat=Client::field($d,'category_id',18);$category=$cat===''?null:self::id($cat);if($cat!==''&&!$category)throw new InvalidArgumentException('Categoria inválida.');
        $active=self::choice($d,'status',self::STATUSES)==='active'?1:0;$notes=Client::field($d,'internal_notes',3000,false,true);
        $reason=Client::field($d,'reason',500,false,true);$key=Client::field($d,'request_key',64,true);if(!preg_match('/^[a-f0-9]{64}$/D',$key))throw new InvalidArgumentException('Formulário inválido.');
        return Database::write(static function(PDO $db)use($id,$rev,$title,$desc,$kind,$billing,$price,$cost,$category,$active,$notes,$reason,$key):int{
            $a=self::actor();$old=$id?self::find($id):null;
            if($id&&(!$old||(int)$old['revision']!==$rev))throw new InvalidArgumentException('Cadastro alterado. Recarregue a página.');
            if($category){$c=self::category($category);if(!$c||($active&&!$c['active']))throw new InvalidArgumentException('Para ativar o item, selecione uma categoria ativa ou deixe sem categoria.');}
            $values=['category_id'=>$category,'kind'=>$kind,'title'=>$title,'description'=>$desc,'billing_unit'=>$billing,'price_cents'=>$price,'cost_cents'=>$cost,'internal_notes'=>$notes,'active'=>$active];
            if($old){
                if(((int)$old['price_cents']!==$price||(int)$old['cost_cents']!==$cost||(int)$old['active']!==$active||$old['billing_unit']!==$billing)&&$reason==='')throw new InvalidArgumentException('Informe o motivo da alteração de preço, custo, unidade ou situação.');
                $labels=['category_id'=>'categoria','kind'=>'tipo','title'=>'título','description'=>'escopo','billing_unit'=>'unidade','price_cents'=>'preço','cost_cents'=>'custo','internal_notes'=>'notas internas','active'=>'situação'];$changed=[];
                foreach($values as $k=>$v)if((string)$v!==(string)$old[$k])$changed[]=$labels[$k];
                if(!$changed)return $id;
                self::exec($db,'UPDATE commercial_catalog SET '.implode(',',array_map(static fn($k)=>$k.'=?',array_keys($values))).',revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?',[...array_values($values),$id]);
                $event='Cadastro atualizado: '.implode(', ',$changed).'.';
            }else{
                if(self::rows('SELECT id FROM commercial_catalog WHERE request_key=?',[$key]))throw new InvalidArgumentException('Este formulário já foi salvo. Consulte o catálogo.');
                self::exec($db,'INSERT INTO commercial_catalog(request_key,category_id,kind,title,description,billing_unit,price_cents,cost_cents,internal_notes,active,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)',[$key,...array_values($values),$a['id']]);
                $id=(int)$db->lastInsertId();$event='Item cadastrado.';
            }
            self::exec($db,'INSERT INTO commercial_catalog_history(catalog_id,actor_id,actor_name,description,prior_price_cents,price_cents,prior_cost_cents,cost_cents) VALUES (?,?,?,?,?,?,?,?)',[$id,$a['id'],$a['name'],$event.($reason!==''?' Motivo: '.$reason:''),$old['price_cents']??null,$price,$old['cost_cents']??null,$cost]);
            return $id;
        });
    }
    // Resolve origin inside the same serialized write as the proposal; no client-supplied cost/price references.
    public static function resolveOrigin(PDO $db,int $proposalId,array $link):?array{
        $catalogId=$link['catalog_id'];$revision=$link['catalog_revision'];$source=$link['source_item_id'];
        if(!$catalogId)return null;
        if($source){
            $s=$db->prepare('SELECT l.catalog_id,l.catalog_revision,l.catalog_title,l.catalog_kind,l.billing_unit,l.reference_price_cents,l.reference_cost_cents FROM proposal_catalog_links l JOIN proposal_items i ON i.id=l.proposal_item_id WHERE i.id=? AND i.proposal_id=?');
            $s->execute([$source,$proposalId]);$old=$s->fetch();
            if(!$proposalId||!$old||(int)$old['catalog_id']!==$catalogId||(int)$old['catalog_revision']!==$revision)throw new InvalidArgumentException('Origem comercial inválida ou alterada. Recarregue a proposta e selecione o catálogo novamente.');
            return $old;
        }
        $s=$db->prepare('SELECT i.id catalog_id,i.revision catalog_revision,i.title catalog_title,i.kind catalog_kind,i.billing_unit,i.price_cents reference_price_cents,i.cost_cents reference_cost_cents FROM '.self::FROM.' WHERE i.id=? AND '.self::SELECTABLE);
        $s->execute([$catalogId]);$r=$s->fetch();
        if(!$r||(int)$r['catalog_revision']!==$revision)throw new InvalidArgumentException('Um item do catálogo foi alterado ou arquivado. Pesquise e aplique a versão atual, ou desvincule para salvar como item livre.');
        return $r;
    }
}
