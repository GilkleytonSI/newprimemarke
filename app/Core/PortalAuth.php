<?php
declare(strict_types=1);
namespace App\Core;
use App\Models\PortalAccount;
final class PortalAuth{
 public static function user(bool $fresh=false):?array{
  $id=$_SESSION['pm_portal_id']??null;$now=time();
  if(!is_int($id)||$id<1||$now-(int)($_SESSION['pm_portal_seen']??0)>7200||$now-(int)($_SESSION['pm_portal_start']??0)>86400){self::clear();return null;}
  $a=PortalAccount::find($id);
  if(!$a||!PortalAccount::usable($a)||(int)$a['session_version']!==($_SESSION['pm_portal_version']??null)){self::clear();return null;}
  $_SESSION['pm_portal_seen']=$now;return $a;
 }
 private static function clear():void{unset($_SESSION['pm_portal_id'],$_SESSION['pm_portal_version'],$_SESSION['pm_portal_seen'],$_SESSION['pm_portal_start']);}
 public static function login(string $email,string $password):bool{
  $a=PortalAccount::authenticate($email,$password,(string)($_SERVER['REMOTE_ADDR']??'unknown'));if(!$a)return false;
  session_regenerate_id(true);unset($_SESSION['csrf_token']);$_SESSION['pm_portal_id']=(int)$a['client_id'];$_SESSION['pm_portal_version']=(int)$a['session_version'];$_SESSION['pm_portal_seen']=$_SESSION['pm_portal_start']=time();return true;
 }
 public static function logout():void{self::clear();unset($_SESSION['csrf_token']);session_regenerate_id(true);}
 public static function requireUser():array{
  $a=self::user();if(!$a){header('Location: '.base_url('portal/login'),true,303);exit;}return $a;
 }
}
