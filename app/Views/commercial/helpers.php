<?php
use App\Models\{CommercialCatalog as Catalog,Proposal,Lead};
$prefix='admin';$portal=false;$active='commercial';
require dirname(__DIR__).'/support/helpers.php';
$money=static fn($v)=>Proposal::money((int)$v);
$margin=static function($price,$cost){$n=Catalog::margin((int)$price,(int)$cost);return $n===null?'—':number_format($n,2,',','.').'%';};
$categoryOptions=[''=>'Sem categoria'];foreach($categories??[] as $c)$categoryOptions[(string)$c['id']]=$c['name'].($c['active']?'':' (arquivada)');
$pagination=static function(array $list,string $path,array $params,string $key='page')use($url){if($list['pages']<=1)return;?><nav class="sup-pagination" aria-label="Paginação"><?php if($list['page']>1):?><a class="sup-btn secondary" href="<?= $url($path,array_merge($params,[$key=>$list['page']-1])) ?>">Anterior</a><?php endif;?><span>Página <?= (int)$list['page'] ?> de <?= (int)$list['pages'] ?></span><?php if($list['page']<$list['pages']):?><a class="sup-btn secondary" href="<?= $url($path,array_merge($params,[$key=>$list['page']+1])) ?>">Próxima</a><?php endif;?></nav><?php };
