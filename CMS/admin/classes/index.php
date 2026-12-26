<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin','campus_admin']);
verifyCsrf();$message=$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{$db=campusDb();if(trim($_POST['name']??'')==='')throw new RuntimeException('Class name is required.');
 $stmt=$db->prepare('INSERT INTO classes(name,level) VALUES(:name,:level)');$stmt->execute(['name'=>trim($_POST['name']),'level'=>(int)($_POST['level']?:1)]);logActivity('Class created','Academics',(string)$db->lastInsertId());$message='Class created.';
 }catch(Throwable $e){$error=$e instanceof PDOException?'The class name already exists.':$e->getMessage();}
}
$rows=campusDb()->query('SELECT c.*,COUNT(s.id) section_count FROM classes c LEFT JOIN sections s ON s.class_id=c.id GROUP BY c.id ORDER BY c.level,c.name')->fetchAll();
$pageTitle='Classes';require __DIR__.'/../../includes/header.php';require __DIR__.'/../../includes/sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Academic management</p><h1>Classes & Sections</h1></div><div class="topbar-actions"><button class="btn btn-primary" id="openClass" style="height:40px;padding:0 14px"><i class="fa-solid fa-plus"></i> Add class</button></div></header><section class="module-content"><?php if($message):?><div class="alert alert-success"><?=$message?></div><?php endif;if($error):?><div class="alert alert-error"><?=htmlspecialchars($error)?></div><?php endif;?>
<div class="panel table-panel-full"><?php if($rows):?><div class="table-scroll" style="padding:18px"><table><thead><tr><th>Class</th><th>Level</th><th>Sections</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><strong><?=htmlspecialchars($r['name'])?></strong></td><td><?=$r['level']?></td><td><?=$r['section_count']?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-school"></i><strong>No classes created</strong></div><?php endif;?></div></section></main>
<dialog id="classDialog" class="module-dialog"><form method="post" class="dialog-form"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><div class="dialog-header"><div><p>Academic structure</p><h2>Add class</h2></div><button type="button" class="icon-btn" onclick="classDialog.close()">×</button></div><div class="form-grid"><label>Class name *<input name="name" required></label><label>Level<input type="number" name="level" value="1" min="1"></label></div><div class="dialog-actions"><button type="button" class="btn" onclick="classDialog.close()">Cancel</button><button class="btn btn-primary" type="submit">Save class</button></div></form></dialog><script>const classDialog=document.getElementById('classDialog');document.getElementById('openClass').onclick=()=>classDialog.showModal()</script><?php require __DIR__.'/../../includes/footer.php';?>
