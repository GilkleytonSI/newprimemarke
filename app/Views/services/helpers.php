<?php
use App\Models\{RecurringService as Service,Finance,Lead};
require dirname(__DIR__).'/support/helpers.php';
$money=static fn($v)=>Finance::money((int)$v);
$decimal=static fn($v)=>number_format(((int)$v)/100,2,',','');
$statePill=static function(array $r)use($e):string{
    $s=Service::state($r);$style=['active'=>'resolved','scheduled'=>'open','due'=>'waiting_team','overdue'=>'urgent','paused'=>'waiting_client','cancelled'=>'closed','inactive_client'=>'closed'][$s];
    return '<span class="sup-pill '.$style.'">'.$e(Service::STATES[$s]).'</span>';
};
$layout=dirname(__DIR__).'/'.($portal?'portal':'admin').'/layout.php';
