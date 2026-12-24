<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Acesso negado'); }
spl_autoload_register(static function(string $class): void {
    if (strncmp($class,'App\\',4)!==0) return;
    $file=dirname(__DIR__).'/app/'.str_replace('\\','/',substr($class,4)).'.php';
    if (is_file($file)) require $file;
});
