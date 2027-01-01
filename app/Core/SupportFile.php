<?php
declare(strict_types=1);
namespace App\Core;
final class SupportFile{
 public static function inspect(?array $f):?array{
  if($f===null||($f['error']??null)===UPLOAD_ERR_NO_FILE)return null;
  return DeliveryFile::inspect($f);
 }
 public static function path(string $name):string{
  if(!preg_match('/^[a-f0-9]{64}\.bin$/D',$name))throw new \InvalidArgumentException('Arquivo inválido.');
  return dirname(__DIR__,2).'/storage/support/'.$name;
 }
 public static function move(array $file):string{
  $path=self::path($file['storage']);$dir=dirname($path);
  if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))throw new \InvalidArgumentException('Diretório de anexos indisponível.');
  if(file_exists($path)||!move_uploaded_file($file['tmp'],$path))throw new \InvalidArgumentException('Não foi possível armazenar o anexo.');
  @chmod($path,0600);return $path;
 }
 public static function download(array $file):void{
  $path=self::path($file['storage_name']);$hash=is_file($path)&&is_readable($path)?@hash_file('sha256',$path):false;
  if(!is_string($hash)||@filesize($path)!==(int)$file['size_bytes']||!hash_equals($file['sha256'],$hash)){http_response_code(404);echo 'Arquivo indisponível.';return;}
  $ext=strtolower(pathinfo($file['original_name'],PATHINFO_EXTENSION));if(!in_array($ext,['pdf','zip','png','jpg','jpeg','webp','txt'],true)){http_response_code(404);return;}
  header('Content-Type: application/octet-stream');header('Content-Disposition: attachment; filename="anexo-'.(int)$file['id'].'.'.$ext.'"; filename*=UTF-8\'\''.rawurlencode($file['original_name']));header('Content-Length: '.(int)$file['size_bytes']);readfile($path);
 }
}
