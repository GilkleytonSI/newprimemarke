<?php
require dirname(__DIR__).'/finance/helpers.php';
$finTab='payable';
$expenseStatus=static function(array $r)use($e){$s=\App\Models\Expense::state($r);$class=['pending'=>'open','partial'=>'waiting_team','overdue'=>'urgent','paid'=>'resolved','cancelled'=>'closed'][$s];return '<span class="sup-pill '.$class.'">'.$e(\App\Models\Expense::STATUSES[$s]).'</span>';};
