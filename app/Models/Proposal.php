<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\{Database,AdminAuth,AccessDenied};
use PDO;

final class Proposal {
 public const STATUSES=['draft'=>'Rascunho','sent'=>'Aguardando resposta','accepted'=>'Aceita','rejected'=>'Recusada','expired'=>'Vencida','cancelled'=>'Cancelada'];
 public const EVENTS=['created'=>'Cadastro','edited'=>'Edição','sent'=>'Disponibilizada','link_rotated'=>'Link renovado','accepted'=>'Aceite do cliente','rejected'=>'Recusa do cliente','cancelled'=>'Cancelamento'];
 public const DISCOUNTS=['none'=>'Sem desconto','fixed'=>'Valor fixo (R$)','percent'=>'Percentual (%)'];
 public const MAX_SUBTOTAL=100000000000;
 public static function ref(int $id):string{return 'PRO-'.str_pad((string)$id,5,'0',STR_PAD_LEFT);}
 public static function effective(array $p):string{return $p['status']==='sent'&&$p['valid_until']<Lead::today()?'expired':$p['status'];}
 public static function money(int $c):string{return 'R$ '.number_format($c/100,2,',','.');}
 public static function decimal(int $c):string{return number_format($c/100,2,',','');}
 private static function text(array $v,string $key,int $max,bool $required=false,bool $multi=false):string{
  $value=$v[$key]??'';
  if(!is_string($value)||!mb_check_encoding($value,'UTF-8'))throw new \InvalidArgumentException('Campo inválido: '.$key.'.');
  $value=trim($value);
  if(mb_strlen($value)>$max||($required&&$value==='')||preg_match($multi?'/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/':'/[\x00-\x1F\x7F]/',$value))throw new \InvalidArgumentException('Confira o campo '.$key.' (limite '.$max.' caracteres).');
  return $value;
 }
 public static function number(string $v,int $max):int{
  // Accept dot or comma decimals without grouping; never use floats for arithmetic.
  if(!preg_match('/^([0-9]{1,9})(?:[,.]([0-9]{1,2}))?$/D',trim($v),$m))throw new \InvalidArgumentException('Informe valores numéricos com até duas casas decimais, sem separador de milhar.');
  $n=(int)$m[1]*100+(int)str_pad($m[2]??'',2,'0',STR_PAD_RIGHT);
  if($n>$max)throw new \InvalidArgumentException('Valor acima do limite permitido.');
  return $n;
 }
 public static function validate(array $d):array{
  $title=self::text($d,'title',160,true);
  $valid=self::text($d,'valid_until',10,true);
  $date=\DateTimeImmutable::createFromFormat('!Y-m-d',$valid);
  if(!$date||$date->format('Y-m-d')!==$valid||$valid<Lead::today())throw new \InvalidArgumentException('Escolha uma data de validade atual ou futura.');
  $delivery=self::text($d,'delivery',240);
  $payment=self::text($d,'payment_terms',1800,true,true);
  $terms=self::text($d,'terms',4000,false,true);
  $raw=$d['items']??null;
  if(!is_array($raw)||count($raw)<1||count($raw)>20)throw new \InvalidArgumentException('Informe de 1 a 20 itens.');
  $items=[];$links=[];$subtotal=0;$usedSources=[];
  foreach($raw as $row){
   if(!is_array($row))throw new \InvalidArgumentException('Item inválido.');
   $name=self::text($row,'title',120,true);$description=self::text($row,'description',600,false,true);
   $qty=self::text($row,'quantity',4,true);
   if(!preg_match('/^[1-9][0-9]{0,3}$/D',$qty)||(int)$qty>1000)throw new \InvalidArgumentException('Quantidade deve ser um inteiro entre 1 e 1000.');
   $unit=self::number(self::text($row,'unit',20,true),100000000);
   $line=(int)$qty*$unit;$subtotal+=$line;
   if($subtotal>self::MAX_SUBTOTAL)throw new \InvalidArgumentException('Subtotal acima do limite do módulo.');
   $items[]=['title'=>$name,'description'=>$description,'quantity'=>(int)$qty,'unit_cents'=>$unit,'total_cents'=>$line];
   $ids=[];foreach(['catalog_id','catalog_revision','source_item_id'] as $key){
    $rawId=self::text($row,$key,18);$ids[$key]=$rawId===''?0:CommercialCatalog::id($rawId);
    if($rawId!==''&&!$ids[$key])throw new \InvalidArgumentException('Identificador de catálogo inválido.');
   }
   if(($ids['catalog_id']>0)!==($ids['catalog_revision']>0)||(!$ids['catalog_id']&&$ids['source_item_id']))throw new \InvalidArgumentException('Referência de catálogo incompleta.');
   if($ids['source_item_id']){if(isset($usedSources[$ids['source_item_id']]))throw new \InvalidArgumentException('O mesmo vínculo anterior foi enviado mais de uma vez.');$usedSources[$ids['source_item_id']]=true;}
   $links[]=$ids;

  }
  $type=self::text($d,'discount_type',12,true);
  if(!isset(self::DISCOUNTS[$type]))throw new \InvalidArgumentException('Tipo de desconto inválido.');
  $rawDiscount=self::text($d,'discount_value',20);
  $value=$type==='none'?0:self::number($rawDiscount===''?'0':$rawDiscount,$type==='percent'?10000:self::MAX_SUBTOTAL);
  $discount=$type==='percent'?intdiv($subtotal*$value+5000,10000):$value;
  if($discount>$subtotal)throw new \InvalidArgumentException('O desconto não pode superar o subtotal.');
  return ['data'=>['title'=>$title,'valid_until'=>$valid,'delivery'=>$delivery,'payment_terms'=>$payment,'terms'=>$terms,'subtotal_cents'=>$subtotal,'discount_type'=>$type,'discount_value'=>$value,'discount_cents'=>$discount,'total_cents'=>$subtotal-$discount],'items'=>$items,'links'=>$links];
 }
 private static function actor(string $permission='proposals.manage'):array{
  $actor=AdminAuth::user(true);
  if(!$actor||!AdminAuth::can($permission))throw new AccessDenied('Você não tem permissão para realizar esta ação.');
  return $actor;
 }
 private static function snapshot(PDO $db,int $leadId):string{
  $s=$db->prepare('SELECT name,company,email,phone FROM leads WHERE id=?');$s->execute([$leadId]);$lead=$s->fetch();
  if(!$lead)throw new \InvalidArgumentException('Lead não encontrado.');
  $issuer=['name'=>SiteSettings::get('brand_name'),'email'=>SiteSettings::get('contact_email'),'phone'=>SiteSettings::get('contact_phone'),'site'=>SiteSettings::get('site_url')];
  return json_encode(['client'=>$lead,'issuer'=>$issuer],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
 }
 private static function event(PDO $db,int $id,?array $actor,string $event,string $description,string $client='Cliente'):void{
  $s=$db->prepare('INSERT INTO proposal_history(proposal_id,actor_id,actor_name,event_type,description) VALUES (?,?,?,?,?)');
  $s->execute([$id,$actor['id']??null,$actor['name']??$client,$event,$description]);
 }
 private static function leadEvent(PDO $db,int $lead,int $proposal,?array $actor,string $description,?string $status=null,string $client='Cliente'):void{
  $s=$db->prepare('SELECT status,follow_up FROM leads WHERE id=?');$s->execute([$lead]);$row=$s->fetch();
  if(!$row)throw new \InvalidArgumentException('Lead não encontrado.');
  $name=$actor['name']??$client;
  $insert=$db->prepare('INSERT INTO lead_history(lead_id,actor_id,actor_name,event_type,description) VALUES (?,?,?,?,?)');
  $insert->execute([$lead,$actor['id']??null,$name,'proposal',self::ref($proposal).' — '.$description]);
  // A proposal acceptance wins the opportunity. Sending does not reopen a manually closed lead.
  if($status==='quoted'&&Lead::closed($row['status']))$status=null;
  if($status!==null&&$status!==$row['status']){
   $due=Lead::closed($status)?null:$row['follow_up'];
   $s=$db->prepare('UPDATE leads SET status=?,follow_up=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');
   $s->execute([$status,$due,$lead]);
   $insert->execute([$lead,$actor['id']??null,$name,'status',Lead::STATUSES[$row['status']].' → '.Lead::STATUSES[$status]]);
   if($due!==$row['follow_up'])$insert->execute([$lead,$actor['id']??null,$name,'follow_up',Lead::date($row['follow_up']).' → Sem data']);
  }else{
   $s=$db->prepare('UPDATE leads SET revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');$s->execute([$lead]);
  }
 }
 private static function row(PDO $db,int $id):?array{
  $s=$db->prepare('SELECT * FROM proposals WHERE id=?');$s->execute([$id]);$p=$s->fetch();return $p?:null;
 }
 private static function hydrate(PDO $db,array $p,bool $withCatalog=false):array{
  // Public proposals and contract/PDF generation keep the original public projection.
  $sql=$withCatalog?'SELECT i.title,i.description,i.quantity,i.unit_cents,i.total_cents,i.id source_item_id,l.catalog_id,l.catalog_revision,l.catalog_title,l.catalog_kind,l.billing_unit,l.reference_price_cents,l.reference_cost_cents FROM proposal_items i LEFT JOIN proposal_catalog_links l ON l.proposal_item_id=i.id WHERE i.proposal_id=? ORDER BY i.position,i.id':'SELECT title,description,quantity,unit_cents,total_cents FROM proposal_items WHERE proposal_id=? ORDER BY position,id';
  $s=$db->prepare($sql);$s->execute([$p['id']]);
  $p['items']=$s->fetchAll();$p['snapshot']=json_decode($p['snapshot'],true,512,JSON_THROW_ON_ERROR);$p['effective']=self::effective($p);
  unset($p['token_hash']);return $p;
 }
 public static function find(int $id,bool $withCatalog=false):?array{$db=Database::pdo();$p=self::row($db,$id);return $p?self::hydrate($db,$p,$withCatalog):null;}
 public static function publicFind(string $token):?array{
  if(!preg_match('/^[a-f0-9]{64}$/D',$token))return null;
  $db=Database::pdo();$s=$db->prepare("SELECT * FROM proposals WHERE token_hash=? AND status<>'draft'");$s->execute([hash('sha256',$token)]);$row=$s->fetch();
  return $row?self::hydrate($db,$row):null;
 }
 private static function persistItems(PDO $db,int $id,array $items,array $links,bool $existing):void{
  // Read previous snapshots before replacing draft rows (cascade removes only draft origins).
  $origins=[];
  foreach($links as $position=>$link){
   if($link['catalog_id']){
    self::actor('commercial.manage');
    $origin=CommercialCatalog::resolveOrigin($db,$existing?$id:0,$link);
    $items[$position]['description']=CommercialCatalog::lineDescription($items[$position]['description'],$origin['billing_unit']);
    $origins[$position]=$origin;
   }
  }
  $s=$db->prepare('DELETE FROM proposal_items WHERE proposal_id=?');$s->execute([$id]);
  $s=$db->prepare('INSERT INTO proposal_items(proposal_id,position,title,description,quantity,unit_cents,total_cents) VALUES (?,?,?,?,?,?,?)');
  $linkStmt=$db->prepare('INSERT INTO proposal_catalog_links(proposal_item_id,catalog_id,catalog_revision,catalog_title,catalog_kind,billing_unit,reference_price_cents,reference_cost_cents) VALUES (?,?,?,?,?,?,?,?)');
  foreach($items as $position=>$row){
   $s->execute([$id,$position,...array_values($row)]);
   if(isset($origins[$position])){
    $itemId=(int)$db->lastInsertId();$o=$origins[$position];
    $linkStmt->execute([$itemId,$o['catalog_id'],$o['catalog_revision'],$o['catalog_title'],$o['catalog_kind'],$o['billing_unit'],$o['reference_price_cents'],$o['reference_cost_cents']]);
   }
  }
 }
 public static function save(int $id,int $leadId,int $revision,array $input):int{
  $validated=self::validate($input);$data=$validated['data'];$items=$validated['items'];$links=$validated['links'];
  return Database::write(static function(PDO $db)use($id,$leadId,$revision,$data,$items,$links):int{
   $actor=self::actor();
   if($id){
    $old=self::row($db,$id);
    if(!$old||$old['status']!=='draft'||(int)$old['revision']!==$revision)throw new \InvalidArgumentException('A proposta não é mais um rascunho ou foi alterada. Recarregue a página.');
    $leadId=(int)$old['lead_id'];$snapshot=self::snapshot($db,$leadId);
    $s=$db->prepare('UPDATE proposals SET title=?,valid_until=?,delivery=?,payment_terms=?,terms=?,subtotal_cents=?,discount_type=?,discount_value=?,discount_cents=?,total_cents=?,snapshot=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');
    $s->execute([...array_values($data),$snapshot,$id]);
   }else{
    $snapshot=self::snapshot($db,$leadId);
    $s=$db->prepare("INSERT INTO proposals(lead_id,title,valid_until,delivery,payment_terms,terms,subtotal_cents,discount_type,discount_value,discount_cents,total_cents,snapshot,created_by,response_note) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,'')");
    $s->execute([$leadId,...array_values($data),$snapshot,$actor['id']]);$id=(int)$db->lastInsertId();
    self::event($db,$id,$actor,'created','Rascunho criado.');
    self::leadEvent($db,$leadId,$id,$actor,'Proposta comercial criada.');
    self::persistItems($db,$id,$items,$links,false);return $id;
   }
   self::persistItems($db,$id,$items,$links,true);self::event($db,$id,$actor,'edited','Rascunho atualizado.');
   return $id;
  });
 }
 public static function release(int $id,int $revision,bool $rotate=false):string{
  return Database::write(static function(PDO $db)use($id,$revision,$rotate):string{
   $actor=self::actor();$p=self::row($db,$id);
   if(!$p||(int)$p['revision']!==$revision||($rotate?self::effective($p)!=='sent':$p['status']!=='draft')||$p['valid_until']<Lead::today())throw new \InvalidArgumentException('A proposta não pode ser disponibilizada ou renovada neste status. Confira a validade e recarregue.');
   if(!$rotate){
    $s=$db->prepare("SELECT id FROM proposals WHERE lead_id=? AND status='sent' AND valid_until>=? AND id<>? LIMIT 1");$s->execute([$p['lead_id'],Lead::today(),$id]);
    if($s->fetchColumn()!==false)throw new \InvalidArgumentException('Já existe uma proposta aguardando resposta para este lead. Cancele-a antes de disponibilizar outra.');
   }
   $token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);
   if($rotate){
    $s=$db->prepare('UPDATE proposals SET token_hash=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');$s->execute([$hash,$id]);
    self::event($db,$id,$actor,'link_rotated','Novo link privado gerado. O anterior foi invalidado.');
   }else{
    // The snapshot displayed in the reviewed draft is frozen, not silently refreshed.
    $s=$db->prepare("UPDATE proposals SET status='sent',token_hash=?,sent_at=UTC_TIMESTAMP(),revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?");$s->execute([$hash,$id]);
    self::event($db,$id,$actor,'sent','Proposta disponibilizada para resposta por link privado.');
    self::leadEvent($db,(int)$p['lead_id'],$id,$actor,'Proposta disponibilizada; aguardando resposta.','quoted');
   }
   return $token;
  });
 }
 public static function cancel(int $id,int $revision):void{
  Database::write(static function(PDO $db)use($id,$revision):void{
   $actor=self::actor();$p=self::row($db,$id);
   if(!$p||(int)$p['revision']!==$revision||!in_array($p['status'],['draft','sent'],true))throw new \InvalidArgumentException('Não é possível cancelar esta proposta.');
   $s=$db->prepare("UPDATE proposals SET status='cancelled',revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?");$s->execute([$id]);
   self::event($db,$id,$actor,'cancelled','Proposta cancelada; nenhuma resposta adicional será aceita.');
   self::leadEvent($db,(int)$p['lead_id'],$id,$actor,'Proposta cancelada.');
  });
 }
 public static function respond(string $token,array $d):void{
  if(!preg_match('/^[a-f0-9]{64}$/D',$token))throw new \InvalidArgumentException('Link inválido.');
  $decision=self::text($d,'decision',12,true);$name=self::text($d,'response_name',120,true);$note=self::text($d,'response_note',1800,false,true);
  if(!in_array($decision,['accepted','rejected'],true)||mb_strlen($name)<2||($d['confirm']??null)!=='1')throw new \InvalidArgumentException('Informe seu nome, escolha a resposta e confirme.');
  Database::write(static function(PDO $db)use($token,$decision,$name,$note):void{
   $s=$db->prepare('SELECT * FROM proposals WHERE token_hash=?');$s->execute([hash('sha256',$token)]);$p=$s->fetch();
   if(!$p||self::effective($p)!=='sent')throw new \InvalidArgumentException('Esta proposta já foi respondida, cancelada ou está vencida.');
   $id=(int)$p['id'];
   $s=$db->prepare('UPDATE proposals SET status=?,response_name=?,response_note=?,responded_at=UTC_TIMESTAMP(),revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=?');
   $s->execute([$decision,$name,$note,$id]);
   self::event($db,$id,null,$decision,$decision==='accepted'?'Aceite registrado pelo link privado.':'Recusa registrada pelo link privado.',$name);
   self::leadEvent($db,(int)$p['lead_id'],$id,null,$decision==='accepted'?'Cliente aceitou a proposta.':'Cliente recusou a proposta.',$decision==='accepted'?'won':null,$name);
  });
 }
 public static function timeline(int $id):array{
  $s=Database::pdo()->prepare('SELECT * FROM proposal_history WHERE proposal_id=? ORDER BY id DESC');$s->execute([$id]);return $s->fetchAll();
 }
 public static function forLead(int $id):array{
  $s=Database::pdo()->prepare('SELECT id,title,status,valid_until,total_cents,created_at FROM proposals WHERE lead_id=? ORDER BY id DESC LIMIT 10');$s->execute([$id]);return $s->fetchAll();
 }
 public static function stats():array{
  $counts=array_fill_keys(array_keys(self::STATUSES),0);$values=$counts;
  $s=Database::pdo()->prepare("SELECT CASE WHEN status='sent' AND valid_until<? THEN 'expired' ELSE status END AS stage,COUNT(*) AS n,COALESCE(SUM(total_cents),0) AS amount FROM proposals GROUP BY stage");
  $s->execute([Lead::today()]);foreach($s->fetchAll() as $r){$counts[$r['stage']]=(int)$r['n'];$values[$r['stage']]=(int)$r['amount'];}return ['counts'=>$counts,'totals'=>$values];
 }
 public static function listing(string $q,string $status,int $leadId,int $page):array{
  $parts=[];$args=[];
  if($leadId){$parts[]='p.lead_id=?';$args[]=$leadId;}
  if($status==='expired'){$parts[]="p.status='sent' AND p.valid_until<?";$args[]=Lead::today();}
  elseif($status==='sent'){$parts[]="p.status='sent' AND p.valid_until>=?";$args[]=Lead::today();}
  elseif(isset(self::STATUSES[$status])){$parts[]='p.status=?';$args[]=$status;}
  if($q!==''){
   $like='%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';$expr=["p.title LIKE ? ESCAPE '!'","l.name LIKE ? ESCAPE '!'","l.company LIKE ? ESCAPE '!'"];array_push($args,$like,$like,$like);
   if(preg_match('/^(?:PRO-)?0*([1-9][0-9]{0,17})$/iD',$q,$m)){$expr[]='p.id=?';$args[]=$m[1];}$parts[]='('.implode(' OR ',$expr).')';
  }
  $where=$parts?' WHERE '.implode(' AND ',$parts):'';$db=Database::pdo();$from=' FROM proposals p JOIN leads l ON l.id=p.lead_id';
  $s=$db->prepare('SELECT COUNT(*)'.$from.$where);$s->execute($args);$total=(int)$s->fetchColumn();$pages=max(1,(int)ceil($total/15));$page=max(1,min($page,$pages));
  $s=$db->prepare('SELECT p.id,p.lead_id,p.title,p.status,p.valid_until,p.total_cents,p.created_at,l.name AS lead_name'.$from.$where.' ORDER BY p.id DESC LIMIT 15 OFFSET '.(($page-1)*15));$s->execute($args);
  return ['items'=>$s->fetchAll(),'total'=>$total,'page'=>$page,'pages'=>$pages];
 }
 public static function leads(string $q=''):array{
  $db=Database::pdo();$like='%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';$s=$db->prepare("SELECT id,name,company,service FROM leads WHERE name LIKE ? ESCAPE '!' OR company LIKE ? ESCAPE '!' ORDER BY id DESC LIMIT 50");$s->execute([$like,$like]);return $s->fetchAll();
 }
}
