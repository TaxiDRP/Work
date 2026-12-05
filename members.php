<?php
require 'lib.php';require_login();
$mayTimes=can('manage_times');$mayMembers=can('manage_members');
if(!$mayTimes&&!$mayMembers){http_response_code(403);exit('دسترسی غیرمجاز');}
check_csrf();$d=store_read();$edit=null;
if(isset($_GET['edit']))foreach($d['members'] as $m)if((int)$m['id']===(int)$_GET['edit'])$edit=$m;
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $action=$_POST['action']??'';
 if(($action==='delete'||($action==='save'&&(int)($_POST['id']??0)===0))&&!$mayMembers){http_response_code(403);exit('دسترسی غیرمجاز');}
 mutate_store(function(&$d)use($action,$mayTimes,$mayMembers,&$error){
  if($action==='save'){
   $id=(int)($_POST['id']??0);$name=trim($_POST['name']??'');$sid=trim($_POST['server_id']??'—');$start=trim($_POST['start_time']??'');$end=trim($_POST['end_time']??'');
   if((($mayTimes||$id===0)&&(hm_minutes($start)===null||hm_minutes($end)===null))||($mayMembers&&$name==='')){$error='نام و ساعت شروع/پایان معتبر الزامی است.';return;}
   foreach($d['members'] as &$m){
    if((int)$m['id']===$id&&$id>0){
     if($mayTimes){$m['start_time']=$start;$m['end_time']=$end;}
     if($mayMembers){$m['name']=$name;$m['server_id']=$sid;$m['rank']=trim($_POST['rank']??$m['rank']);}
     $newpass=$_POST['new_password']??'';if($mayMembers&&$newpass!==''){if(strlen($newpass)<8){$error='رمز عضو باید حداقل ۸ کاراکتر باشد.';unset($m);return;}$m['password_hash']=password_hash($newpass,PASSWORD_DEFAULT);}
     log_event($d,$mayMembers?'ویرایش عضو و تایم':'ویرایش تایم کاری',$m['name']);unset($m);return;
    }
   }unset($m);
   if(!$mayMembers){$error='دسترسی افزودن عضو را نداری.';return;}
   foreach($d['members'] as $m)if(($m['server_id']??'')===$sid&&$sid!=='—'){$error='این Server ID تکراری است.';return;}
   $pass=$_POST['new_password']??'';if(strlen($pass)<8){$error='برای عضو جدید رمز اولیه حداقل ۸ کاراکتر وارد کن.';return;}
   $d['members'][]=['id'=>$d['next_member_id']++,'name'=>$name,'serial'=>'','server_id'=>$sid,'rank'=>trim($_POST['rank']??'Member'),'start_time'=>$start,'end_time'=>$end,'password_hash'=>password_hash($pass,PASSWORD_DEFAULT),'permissions'=>[],'created_at'=>date('Y-m-d H:i:s')];
   log_event($d,'افزودن عضو',$name);
  }elseif($action==='delete'&&$mayMembers){
   $id=(int)$_POST['id'];foreach($d['members'] as $i=>$m)if((int)$m['id']===$id){$name=$m['name'];array_splice($d['members'],$i,1);log_event($d,'حذف عضو',$name);break;}
  }
 });
 if(!$error)redirect('members.php');$d=store_read();
}
header_ui('مدیریت اعضا و برنامه کاری');
if($error):?><div class="alert err"><?=e($error)?></div><?php endif?>
<?php if($mayMembers||($mayTimes&&$edit)):?>
<div class="panel"><div class="panelhead"><?= $edit?'ویرایش عضو و تایم':'افزودن عضو جدید' ?></div>
<form method="post" class="formgrid"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=e($edit['id']??0)?>">
<?php if($mayMembers):?><div class="field"><label>نام IC</label><input name="name" required value="<?=e($edit['name']??'')?>"></div><div class="field"><label>Server ID</label><input name="server_id" value="<?=e($edit['server_id']??'—')?>"></div><div class="field"><label>Rank</label><input name="rank" value="<?=e($edit['rank']??'Taxi Driver')?>"></div><?php endif?>
<?php if(!$edit||$mayTimes):?><div class="field"><label>شروع تایم</label><input type="time" name="start_time" required value="<?=e($edit['start_time']??'11:00')?>"></div><div class="field"><label>پایان تایم</label><input type="time" name="end_time" required value="<?=e($edit['end_time']??'15:00')?>"></div><?php endif?>
<?php if($mayMembers):?><div class="field wide"><label><?= $edit?'رمز جدید عضو (اختیاری؛ برای فعال‌سازی اعضای قدیمی)':'رمز اولیه پنل عضو (حداقل ۸ کاراکتر)' ?></label><input type="password" name="new_password" minlength="8" <?= $edit?'':'required'?>></div><?php endif?>
<div class="field wide"><button class="btn">ذخیره تغییرات</button></div></form></div><?php endif?>
<div class="panel"><div class="panelhead"><span>اعضای فکشن</span><input class="search" placeholder="جست‌وجو..." data-search="#members"></div><div style="overflow:auto"><table id="members"><thead><tr><th>نام</th><th>Rank</th><th>بازه کاری</th><th>وضعیت</th><th>مدیریت</th></tr></thead><tbody>
<?php foreach($d['members'] as $m):$on=is_in_schedule($m);?><tr><td><?=e($m['name'])?></td><td><?=e($m['rank']??'Member')?></td><td><?=duration_label($m)?></td><td><span class="pill <?=$on?'yes':'no'?>"><?=$on?'در تایم کاری':'خارج از تایم'?></span></td><td><div class="actions"><?php if($mayMembers||$mayTimes):?><a class="mini" href="?edit=<?=$m['id']?>">ویرایش</a><?php endif?><?php if($mayMembers):?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$m['id']?>"><button class="mini" data-confirm="عضو حذف شود؟">حذف</button></form><?php endif?></div></td></tr><?php endforeach?>
<?php if(!$d['members']):?><tr><td colspan="5" class="empty">عضوی ثبت نشده است.</td></tr><?php endif?></tbody></table></div></div><?php footer_ui();?>
