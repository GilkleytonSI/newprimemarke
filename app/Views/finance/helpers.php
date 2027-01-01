<?php
require dirname(__DIR__).'/support/helpers.php';
$money=static fn($c)=>\App\Models\Finance::money((int)$c);
$finStatus=static function(array $r)use($e){$s=\App\Models\Finance::state($r);$class=['pending'=>'open','partial'=>'waiting_team','overdue'=>'urgent','paid'=>'resolved','cancelled'=>'closed'][$s];return '<span class="sup-pill '.$class.'">'.$e(\App\Models\Finance::STATUSES[$s]).'</span>';};
$finLayout=dirname(__DIR__).'/'.($portal?'portal':'admin').'/layout.php';
$historyPages=static function(array $list,string $path,array $params)use($url){if($list['pages']<=1)return;echo '<nav class="sup-pagination" aria-label="Paginação de histórico">';if($list['page']>1)echo '<a href="'.$url($path,$params+['history_page'=>$list['page']-1]).'">Anterior</a>';echo '<span>Página '.(int)$list['page'].' de '.(int)$list['pages'].'</span>';if($list['page']<$list['pages'])echo '<a href="'.$url($path,$params+['history_page'=>$list['page']+1]).'">Próxima</a>';echo '</nav>';};
