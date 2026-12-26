<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin','campus_admin']);
verifyCsrf();
$message=$error='';
$guardSuper=function(PDO $db,int $uid){if(hasRole('super_admin'))return;$st=$db->prepare("SELECT COUNT(*) FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=:id AND r.slug='super_admin'");$st->execute(['id'=>$uid]);if((int)$st->fetchColumn()>0)throw new RuntimeException('Only a super administrator can change this account.');};
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $db=campusDb();$action=$_POST['action']??'';
  if($action==='create'){
   $name=trim($_POST['name']??'');$email=strtolower(trim($_POST['email']??''));$password=$_POST['password']??'';$roleId=(int)$_POST['role_id'];
   if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<8||$roleId<1)throw new RuntimeException('Name, a valid email and a password of at least 8 characters are required.');
   $superId=(int)$db->query("SELECT id FROM roles WHERE slug='super_admin'")->fetchColumn();
   if($roleId===$superId&&!hasRole('super_admin'))throw new RuntimeException('Only a super administrator can create super administrator accounts.');
   $db->beginTransaction();
   $stmt=$db->prepare('INSERT INTO users(name,email,password_hash,status,phone) VALUES(:name,:email,:password,"active",:phone)');
   $stmt->execute(['name'=>$name,'email'=>$email,'password'=>password_hash($password,PASSWORD_DEFAULT),'phone'=>trim($_POST['phone']??'')]);
   $userId=(int)$db->lastInsertId();
   $db->prepare('INSERT INTO user_roles(user_id,role_id) VALUES(:uid,:rid)')->execute(['uid'=>$userId,'rid'=>$roleId]);
   $roleSlug=$db->query('SELECT slug FROM roles WHERE id='.(int)$roleId)->fetchColumn();
   if($roleSlug==='student'&&(int)($_POST['student_id']??0)>0){
    $db->prepare('INSERT IGNORE INTO user_student_links(user_id,student_id) VALUES(:uid,:sid)')
       ->execute(['uid'=>$userId,'sid'=>(int)$_POST['student_id']]);
   }
   if($roleSlug==='parent'&&(int)($_POST['guardian_id']??0)>0){
    $db->prepare('INSERT IGNORE INTO parent_guardian_links(guardian_id,user_id) VALUES(:gid,:uid)')
       ->execute(['gid'=>(int)$_POST['guardian_id'],'uid'=>$userId]);
   }
   if($roleSlug==='teacher'&&(int)($_POST['teacher_id']??0)>0){
    $db->prepare('UPDATE teachers SET user_id=:uid WHERE id=:tid')
       ->execute(['uid'=>$userId,'tid'=>(int)$_POST['teacher_id']]);
   }
   $db->commit();logActivity('User created','System',(string)$userId,['email'=>$email]);$message='User account created.';
  }elseif($action==='status'){
   $userId=(int)$_POST['user_id'];$status=$_POST['status'];$guardSuper($db,$userId);
   if(!in_array($status,['active','inactive','suspended'],true)||$userId<1)throw new RuntimeException('Invalid account status.');
   $db->prepare('UPDATE users SET status=:status WHERE id=:id')->execute(['status'=>$status,'id'=>$userId]);
   logActivity('User status changed','System',(string)$userId,['status'=>$status]);$message='User status updated.';
  }elseif($action==='reset'){
   $userId=(int)$_POST['user_id'];$password=$_POST['password']??'';$guardSuper($db,$userId);
   if(strlen($password)<8||$userId<1)throw new RuntimeException('A password of at least 8 characters is required.');
   $db->prepare('UPDATE users SET password_hash=:password WHERE id=:id')->execute(['password'=>password_hash($password,PASSWORD_DEFAULT),'id'=>$userId]);
   logActivity('User password reset','System',(string)$userId);$message='Password reset successfully.';
  }
 }catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();$error=$e instanceof PDOException?'Email address may already exist or the database rejected the operation.':$e->getMessage();}
}
$db=campusDb();
$users=$db->query('SELECT u.*,GROUP_CONCAT(r.name SEPARATOR ", ") roles FROM users u LEFT JOIN user_roles ur ON ur.user_id=u.id LEFT JOIN roles r ON r.id=ur.role_id GROUP BY u.id ORDER BY u.created_at DESC')->fetchAll();
$roles=$db->query('SELECT id,name,slug FROM roles ORDER BY name')->fetchAll();
$students=$db->query('SELECT id,student_number,first_name,last_name FROM students ORDER BY first_name')->fetchAll();
$guardians=$db->query('SELECT id,name,phone FROM guardians ORDER BY name')->fetchAll();
$teachers=$db->query('SELECT id,employee_number,first_name,last_name FROM teachers ORDER BY first_name')->fetchAll();
$pageTitle='User Management';require __DIR__.'/../../includes/header.php';require __DIR__.'/../../includes/sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>System administration</p><h1>User Management</h1></div><div class="topbar-actions"><button class="btn btn-primary" id="openUser" style="height:40px;padding:0 14px"><i class="fa-solid fa-user-plus"></i> Create user</button></div></header><section class="module-content"><?php if($message):?><div class="alert alert-success"><?=$message?></div><?php endif;if($error):?><div class="alert alert-error"><?=htmlspecialchars($error)?></div><?php endif;?>
<div class="panel table-panel-full"><div class="panel-header" style="padding:18px"><div><p>Accounts</p><h2>System users</h2></div></div><div class="table-scroll" style="padding:0 18px 18px"><table><thead><tr><th>User</th><th>Roles</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($users as $u):?><tr><td><strong><?=htmlspecialchars($u['name'])?></strong><small><?=htmlspecialchars($u['email'])?></small></td><td><?=htmlspecialchars($u['roles']?:'No role')?></td><td><span class="status-pill <?=htmlspecialchars($u['status'])?>"><?=ucfirst($u['status'])?></span></td><td><form method="post" style="display:flex;gap:5px"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="action" value="status"><input type="hidden" name="user_id" value="<?=$u['id']?>"><select name="status" style="height:34px;border:1px solid var(--line);border-radius:7px"><option value="active" <?=$u['status']=='active'?'selected':''?>>Active</option><option value="inactive" <?=$u['status']=='inactive'?'selected':''?>>Inactive</option><option value="suspended" <?=$u['status']=='suspended'?'selected':''?>>Suspended</option></select><button class="text-btn" type="submit">Save</button></form></td></tr><?php endforeach;?></tbody></table></div></div></section></main>
<dialog id="userDialog" class="module-dialog"><form method="post" class="dialog-form"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="action" value="create"><div class="dialog-header"><div><p>Account access</p><h2>Create user</h2></div><button type="button" class="icon-btn" onclick="userDialog.close()">×</button></div><div class="form-grid"><label class="span-2">Full name *<input name="name" required></label><label>Email *<input type="email" name="email" required></label><label>Phone<input name="phone"></label><label>Role *<select name="role_id" id="roleId" required><?php foreach($roles as $r):?><option value="<?=$r['id']?>" data-slug="<?=htmlspecialchars($r['slug'] ?? '')?>"><?=htmlspecialchars($r['name'])?></option><?php endforeach;?></select></label><label>Temporary password *<input type="password" name="password" minlength="8" required></label><label class="span-2" id="studentLink" style="display:none">Student link<select name="student_id"><option value="">No link</option><?php foreach($students as $s):?><option value="<?=$s['id']?>"><?=htmlspecialchars($s['student_number'].' - '.$s['first_name'].' '.$s['last_name'])?></option><?php endforeach;?></select></label><label class="span-2" id="guardianLink" style="display:none">Guardian link<select name="guardian_id"><option value="">No link</option><?php foreach($guardians as $g):?><option value="<?=$g['id']?>"><?=htmlspecialchars($g['name'].' - '.$g['phone'])?></option><?php endforeach;?></select></label><label class="span-2" id="teacherLink" style="display:none">Teacher record link<select name="teacher_id"><option value="">No link</option><?php foreach($teachers as $t):?><option value="<?=$t['id']?>"><?=htmlspecialchars($t['employee_number'].' - '.$t['first_name'].' '.$t['last_name'])?></option><?php endforeach;?></select></label></div><div class="dialog-actions"><button type="button" class="btn" onclick="userDialog.close()">Cancel</button><button class="btn btn-primary" type="submit">Create account</button></div></form></dialog><script>const userDialog=document.getElementById('userDialog');document.getElementById('openUser').onclick=()=>userDialog.showModal();const roleId=document.getElementById('roleId');function showLinks(){const selected=roleId.options[roleId.selectedIndex];document.getElementById('studentLink').style.display=selected.text.toLowerCase().includes('student')?'flex':'none';document.getElementById('guardianLink').style.display=selected.text.toLowerCase().includes('parent')?'flex':'none';document.getElementById('teacherLink').style.display=selected.text.toLowerCase().includes('teacher')?'flex':'none'}roleId.onchange=showLinks;showLinks()</script><?php require __DIR__.'/../../includes/footer.php';?>
