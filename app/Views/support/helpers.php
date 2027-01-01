<?php
use App\Core\Csrf;
use App\Models\{SupportTicket,Lead};
$e=static fn($v)=>htmlspecialchars(is_scalar($v)?(string)$v:'',ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$url=static fn(string $path,array $params=[])=>$e(base_url($prefix.'/'.$path.($params?'?'.http_build_query($params):'')));
$token=$e(Csrf::token());$staff=$staff??[];
$opt=static function(array $options,$selected)use($e){foreach($options as $k=>$v)echo '<option value="'.$e($k).'"'.((string)$k===(is_scalar($selected)?(string)$selected:'')?' selected':'').'>'.$e($v).'</option>';};
$pages=static function(array $list,string $path,array $params=[])use($url){if($list['pages']<=1)return;echo '<nav class="sup-pagination" aria-label="Paginação">';if($list['page']>1)echo '<a class="sup-btn secondary" href="'.$url($path,array_merge($params,['page'=>$list['page']-1])).'">Anterior</a>';echo '<span>Página '.(int)$list['page'].' de '.(int)$list['pages'].'</span>';if($list['page']<$list['pages'])echo '<a class="sup-btn secondary" href="'.$url($path,array_merge($params,['page'=>$list['page']+1])).'">Próxima</a>';echo '</nav>';};
$notices=static function()use($e,$flash,$error){if(!empty($flash['message']))echo '<div class="sup-notice" role="status">'.$e($flash['message']).'</div>';if($error!=='')echo '<div class="sup-notice danger" role="alert">'.$e($error).'</div>';};
$staffOpts=static function($selected)use($staff,$opt){$arr=[''=>'Sem responsável'];foreach($staff as $u)if($u['active']||(int)$u['id']===(int)$selected)$arr[$u['id']]=$u['name'].($u['active']?'':' (inativo)');$opt($arr,$selected);};
$attach=static function(){echo '<label>Anexo opcional <input type="file" name="attachment" accept=".pdf,.zip,.png,.jpg,.jpeg,.webp,.txt"><small>PDF, ZIP, PNG, JPG, WebP ou TXT · até 10 MB.</small></label>';};
