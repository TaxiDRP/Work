<?php
require_once __DIR__.'/config.php';
if(session_status()!==PHP_SESSION_ACTIVE) session_start();

function defaults(): array {
 return ['admins'=>[],'members'=>[],'applications'=>[],'messages'=>[],'logs'=>[],'next_member_id'=>1,'next_application_id'=>1,'next_message_id'=>1];
}
function store_read(): array {
 if(!file_exists(DATA_FILE)) file_put_contents(DATA_FILE,json_encode(defaults(),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),LOCK_EX);
 $d=json_decode(file_get_contents(DATA_FILE)?:'{}',true);
 if(!is_array($d)) $d=[];
 return array_merge(defaults(),$d);
}
function store_write(array $d): void {
 $tmp=DATA_FILE.'.tmp';
 file_put_contents($tmp,json_encode($d,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),LOCK_EX);
 rename($tmp,DATA_FILE);
}
function mutate_store(callable $fn): array {
 $fp=fopen(DATA_FILE,'c+'); if(!$fp) throw new RuntimeException('Cannot open data file');
 flock($fp,LOCK_EX); $raw=stream_get_contents($fp); $d=json_decode($raw?:'{}',true);
 if(!is_array($d)) $d=[]; $d=array_merge(defaults(),$d);
 $fn($d);
 rewind($fp); ftruncate($fp,0); fwrite($fp,json_encode($d,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); fflush($fp);
 flock($fp,LOCK_UN); fclose($fp); return $d;
}
function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function role():string{return $_SESSION['role']??'';}
function logged_in():bool{return in_array(role(),['admin','member'],true);}
function is_admin():bool{return role()==='admin';}
function member_data():?array{
 if(role()!=='member') return null;
 $d=store_read(); foreach($d['members'] as $m) if((int)$m['id']===(int)($_SESSION['member_id']??0)) return $m;
 return null;
}
function can(string $permission):bool{
 if(is_admin()) return true;
 if(role()!=='member') return false;
 $m=member_data(); return $m && in_array($permission,$m['permissions']??[],true);
}
function require_login():void{if(!logged_in()){header('Location: login.php');exit;}}
function require_admin():void{if(!is_admin()){http_response_code(403);exit('دسترسی غیرمجاز');}}
function require_permission(string $p):void{require_login();if(!can($p)){http_response_code(403);exit('شما دسترسی لازم برای این بخش را ندارید.');}}
function csrf():string{if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(24));return $_SESSION['csrf'];}
function check_csrf():void{if($_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(419);exit('درخواست نامعتبر است؛ صفحه را تازه‌سازی کنید.');}}
function log_event(array &$d,string $action,string $member=''):void{$d['logs'][]=['admin'=>$_SESSION['username']??'system','action'=>$action,'member'=>$member,'at'=>date('Y-m-d H:i:s')];$d['logs']=array_slice($d['logs'],-500);}
function hm_minutes(string $t):?int{if(!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$t))return null;[$h,$m]=array_map('intval',explode(':',$t));return $h*60+$m;}
function is_in_schedule(array $m,?int $now=null):bool{
 $start=hm_minutes($m['start_time']??'');$end=hm_minutes($m['end_time']??'');
 if($start===null||$end===null||$start===$end)return false;
 $now=$now??((int)date('G')*60+(int)date('i'));
 return $start<$end?($now>=$start&&$now<$end):($now>=$start||$now<$end);
}
function duration_label(array $m):string{return e(($m['start_time']??'--:--').' تا '.($m['end_time']??'--:--'));}
function header_ui(string $title):void{
 $logged=logged_in(); $m=member_data();
 ?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title)?> | DIAMOND TAXI</title><link rel="stylesheet" href="assets/style.css"></head><body><div class="shell"><aside class="side"><a class="brand" href="index.php"><b>D</b><span>DIAMOND<small>TAXI MANAGEMENT</small></span></a><div class="navcap">ناوبری</div>
 <a href="index.php">▦ صفحه اصلی و تایم‌ها</a>
 <?php if($logged): ?>
 <?php if(is_admin()): ?>
 <a href="admin.php">◈ پنل مدیریت</a>
 <?php else: ?>
 <a href="member.php">♙ پنل من</a><a href="chat.php">✉ پیام‌ها</a>
 <?php endif; ?>
 <?php if(can('review')): ?><a href="applications.php">☷ بررسی ثبت‌نام‌ها</a><?php endif; ?>
 <?php if(can('manage_times')): ?><a href="members.php">◷ مدیریت تایم‌ها</a><?php endif; ?>
 <?php if(can('manage_members')): ?><a href="members.php">♟ مدیریت اعضا</a><?php endif; ?>
 <?php if(is_admin()): ?><a href="permissions.php">⚙ دسترسی‌ها</a><a href="logs.php">⌁ گزارش فعالیت</a><?php endif; ?>
 <?php endif; ?>
 <div class="sidefoot"><?php if($logged): ?><span>● <?=e($_SESSION['username']??'')?></span><a href="logout.php">خروج از حساب ↪</a><?php else: ?><span>● بازدیدکننده</span><a href="login.php">ورود به حساب ↪</a><?php endif; ?></div>
 </aside><main class="main"><header class="top"><div><small>DIAMOND ROLEPLAY / TAXI FACTION</small><h1><?=e($title)?></h1></div><span class="live">● SYSTEM ONLINE</span></header><section class="content"><?php
}
function footer_ui():void{?></section><footer>DIAMOND TAXI MANAGEMENT <span>ذخیره‌سازی داخلی · Asia/Tehran</span></footer></main></div><script src="assets/app.js"></script></body></html><?php }
function redirect(string $to):never{header('Location: '.$to);exit;}
