<?php
declare(strict_types=1);
namespace App\Core;
final class DeliveryFile{
 public const MAX_BYTES=10485760;
 private const TYPES=['pdf'=>['application/pdf'],'zip'=>['application/zip','application/x-zip','application/x-zip-compressed'],'png'=>['image/png'],'jpg'=>['image/jpeg'],'jpeg'=>['image/jpeg'],'webp'=>['image/webp'],'txt'=>['text/plain']];
 public static function path(string $name):string{
  if(!preg_match('/^[a-f0-9]{64}\.bin$/D',$name))throw new \InvalidArgumentException('Arquivo inválido.');
  return dirname(__DIR__,2).'/storage/deliveries/'.$name;
 }
 /** Validate only, then move within the DB transaction; remove on rollback. */
 public static function inspect(array $f):array{
  if(($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name']))throw new \InvalidArgumentException('Selecione um arquivo válido (até 10 MB). Verifique o limite do PHP.');
  $tmp=$f['tmp_name'];$size=filesize($tmp);
  if($size===false||$size<1||$size>self::MAX_BYTES)throw new \InvalidArgumentException('O arquivo deve ter de 1 byte a 10 MB.');
  $name=$f['name']??'';if(!is_string($name)||!mb_check_encoding($name,'UTF-8'))throw new \InvalidArgumentException('Nome de arquivo inválido.');
  $name=basename(str_replace('\\','/',$name));if($name===''||mb_strlen($name)>180||preg_match('/[\x00-\x1F\x7F]/',$name))throw new \InvalidArgumentException('Nome de arquivo inválido ou longo demais.');
  $extension=strtolower(pathinfo($name,PATHINFO_EXTENSION));$mime=(new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
  if(!isset(self::TYPES[$extension])||!in_array($mime,self::TYPES[$extension],true))throw new \InvalidArgumentException('Tipo não permitido. Use PDF, ZIP, PNG, JPG, WebP ou TXT.');
  return ['tmp'=>$tmp,'name'=>$name,'mime'=>$mime,'size'=>$size,'hash'=>hash_file('sha256',$tmp),'storage'=>bin2hex(random_bytes(32)).'.bin'];
 }
 public static function move(array $file):string{
  $path=self::path($file['storage']);$dir=dirname($path);
  if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))throw new \InvalidArgumentException('Diretório privado de entregas indisponível.');
  if(file_exists($path)||!move_uploaded_file($file['tmp'],$path))throw new \InvalidArgumentException('Não foi possível armazenar o arquivo. Confira a permissão de escrita.');
  @chmod($path,0600);return $path;
 }
}
