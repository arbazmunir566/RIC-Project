<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin']);
verifyCsrf();
$message=$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $db=campusDb();
  $roleId=(int)$_POST['role_id'];
  $permissionIds=array_map('intval',$_POST['permission_ids']??[]);
  $db->beginTransaction();
  $db->prepare('DELETE FROM role_permissions WHERE role_id=:rid')->execute(['rid'=>$roleId]);
  $stmt=$db->prepare('INSERT INTO role_permissions(role_id,permission_id) VALUES(:rid,:pid)');
  foreach($permissionIds as $permissionId)$stmt->execute(['rid'=>$roleId,'pid'=>$permissionId]);
  $db->commit();
  logActivity('Role permissions updated','System',(string)$roleId);
  $message='Role permissions updated.';
 }catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();$error=$e->getMessage();}
}
$roles=campusDb()->query('SELECT * FROM roles ORDER BY name')->fetchAll();
$permissions=campusDb()->query('SELECT * FROM permissions ORDER BY module,name')->fetchAll();
$roleId=(int)($_GET['role_id']??$roles[0]['id']);
$assigned=[];
$stmt=campusDb()->prepare('SELECT permission_id FROM role_permissions WHERE role_id=:rid');
$stmt->execute(['rid'=>$roleId]);$assigned=array_map('intval',array_column($stmt->fetchAll(),'permission_id'));
$pageTitle='Roles & Permissions';require __DIR__.'/../../includes/header.php';require __DIR__.'/../../includes/sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Security administration</p><h1>Roles & Permissions</h1></div></header><section class="module-content"><?php if($message):?><div class="alert alert-success"><?=$message?></div><?php endif;if($error):?><div class="alert alert-error"><?=htmlspecialchars($error)?></div><?php endif;?>
<form method="get" class="filter-form panel" style="padding:12px;margin-bottom:14px"><label style="font-size:10px;font-weight:700">Role<select name="role_id" required style="margin-left:7px;height:38px"><?php foreach($roles as $r):?><option value="<?=$r['id']?>" <?=$roleId==$r['id']?'selected':''?>><?=htmlspecialchars($r['name'])?></option><?php endforeach;?></select></label><button class="btn" type="submit" style="height:38px;border:1px solid var(--line)">Load permissions</button></form>
<form method="post" class="panel" style="padding:18px"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="role_id" value="<?=$roleId?>"><div class="panel-header"><div><p>Permission assignment</p><h2>Authorized capabilities</h2></div><button class="btn btn-primary" type="submit" style="height:38px;padding:0 14px">Save permissions</button></div><div class="form-grid" style="margin-top:16px"><?php foreach($permissions as $p):?><label style="height:46px;border:1px solid var(--line);border-radius:8px;padding:12px;flex-direction:row;align-items:center;gap:8px"><input type="checkbox" name="permission_ids[]" value="<?=$p['id']?>" <?=in_array((int)$p['id'],$assigned,true)?'checked':''?>><span><strong><?=htmlspecialchars($p['name'])?></strong><small style="display:block;color:var(--muted);margin-top:3px"><?=htmlspecialchars($p['module'])?></small></span></label><?php endforeach;?></div></form></section></main><?php require __DIR__.'/../../includes/footer.php';?>
