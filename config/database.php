<?php
declare(strict_types=1);
// Local XAMPP defaults only. Use database.local.php or PM_DB_* environment vars in production.
$local = is_file(__DIR__.'/database.local.php') ? require __DIR__.'/database.local.php' : [];
if (!is_array($local)) throw new RuntimeException('Configuração de banco inválida.');
$defaults = ['host'=>'127.0.0.1','port'=>3306,'database'=>'primemarke','username'=>'root','password'=>''];
$names = ['host'=>'HOST','port'=>'PORT','database'=>'NAME','username'=>'USER','password'=>'PASSWORD'];
foreach ($names as $key=>$name) {
    $env = getenv('PM_DB_'.$name);
    $defaults[$key] = $env !== false ? $env : ($local[$key] ?? $defaults[$key]);
}
return $defaults;
