<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin','campus_admin']);
verifyCsrf();$message=$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{$db=campusDb();$stmt=$db->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(:key,:value) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
 foreach(['institution_name','campus_name','institution_address','institution_phone','institution_email','academic_year'] as $key){$stmt->execute(['key'=>$key,'value'=>trim($_POST[$key]??'')]);}logActivity('Campus settings updated','Settings');$message='Settings saved.';
 }catch(Throwable $e){$error=$e->getMessage();}
}
$rows=[];$stmt=campusDb()->query('SELECT setting_key,setting_value FROM settings');foreach($stmt->fetchAll() as $r)$rows[$r['setting_key']]=$r['setting_value'];
$pageTitle='Settings';require __DIR__.'/../../includes/header.php';require __DIR__.'/../../includes/sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>System</p><h1>Campus Settings</h1></div></header><section class="module-content"><?php if($message):?><div class="alert alert-success"><?=$message?></div><?php endif;if($error):?><div class="alert alert-error"><?=htmlspecialchars($error)?></div><?php endif;?>
<div class="panel" style="max-width:760px;padding:20px"><div class="panel-header"><div><p>Institution profile</p><h2>Branding & contact information</h2></div></div><form method="post" class="form-grid" style="margin-top:16px"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><label>Institution name *<input name="institution_name" value="<?=htmlspecialchars($rows['institution_name']??INSTITUTION_NAME)?>" required></label><label>Campus name *<input name="campus_name" value="<?=htmlspecialchars($rows['campus_name']??CAMPUS_NAME)?>" required></label><label class="span-2">Address<input name="institution_address" value="<?=htmlspecialchars($rows['institution_address']??'')?>"></label><label>Phone<input name="institution_phone" value="<?=htmlspecialchars($rows['institution_phone']??'')?>"></label><label>Email<input type="email" name="institution_email" value="<?=htmlspecialchars($rows['institution_email']??'')?>"></label><label>Current academic year<input name="academic_year" value="<?=htmlspecialchars($rows['academic_year']??'2026-2027')?>"></label><div class="span-2"><button class="btn btn-primary" type="submit" style="height:42px;padding:0 16px">Save settings</button></div></form></div></section></main><?php require __DIR__.'/../../includes/footer.php';?>
