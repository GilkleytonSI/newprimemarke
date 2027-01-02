<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Core\{Database,Permissions};
use App\Models\{CommercialCatalog as C,Proposal,Lead};
try{
 $db=Database::pdo();
 if((int)$db->query("SELECT COUNT(*) FROM schema_migrations WHERE version='22'")->fetchColumn()!==1)throw new RuntimeException('Importe a migração 22.');
 C::categories();C::categories(true);C::categoryListing('x',1);C::stats();C::history(0,1);C::uses(0,1);
 $f=['q'=>'CAT-00001','kind'=>'service','status'=>'active','billing_unit'=>'project','category_id'=>0];C::listing($f,1);C::listing($f,1,true);
 if(C::find(0)!==null||Proposal::find(0,true)!==null)throw new RuntimeException('ID inválido.');
 if(C::suggest(60000,'40')!==100000||C::suggest(100,'33,33')!==150||C::margin(100000,60000)!==40.0||C::margin(0,0)!==null)throw new RuntimeException('Precificação incorreta.');
 $desc=C::lineDescription('Escopo','month');if($desc!=="Escopo\nUnidade comercial: Por mês."||C::lineDescription($desc,'month')!==$desc)throw new RuntimeException('Unidade comercial incorreta.');
 $data=['title'=>'Teste sem gravação','valid_until'=>Lead::today(),'payment_terms'=>'À vista','discount_type'=>'percent','discount_value'=>'10','items'=>[['title'=>'Exemplo','description'=>'','quantity'=>'2','unit'=>'100,00']]];
 $r=Proposal::validate($data);if($r['data']['total_cents']!==18000||$r['links'][0]['catalog_id']!==0)throw new RuntimeException('Item livre incompatível.');
 $data['items'][0]+=['catalog_id'=>'1','catalog_revision'=>'2','source_item_id'=>''];$r=Proposal::validate($data);
 if($r['links'][0]['catalog_id']!==1||$r['links'][0]['catalog_revision']!==2||$r['data']['total_cents']!==18000)throw new RuntimeException('Referência ou cálculo incorreto.');
 $data['items'][0]['catalog_revision']='';$rejected=false;try{Proposal::validate($data);}catch(InvalidArgumentException){$rejected=true;}if(!$rejected)throw new RuntimeException('Vínculo inválido aceito.');
 if(Permissions::allows('editor','commercial.manage')||!Permissions::allows('admin','commercial.manage')||!Permissions::allows('superadmin','commercial.manage'))throw new RuntimeException('Permissões incorretas.');
 echo "OK: consultas, valores, cálculo de margem, referências de propostas e permissões. Nenhum dado alterado.\n";
}catch(Throwable $e){fwrite(STDERR,'Verificação falhou: '.($e instanceof PDOException?'SQLSTATE '.$e->getCode().' / MySQL '.($e->errorInfo[1]??'N/A'):$e->getMessage())."\n");exit(1);}
