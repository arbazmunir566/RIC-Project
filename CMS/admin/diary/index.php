<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin','campus_admin','teacher']);verifyCsrf();$message=$error='';
$teacherId=null;$assignedClassIds=[];$assignedSubjectIds=[];
if(hasRole('teacher')&&!hasRole('super_admin')&&!hasRole('campus_admin')){
 $stmt=campusDb()->prepare('SELECT id FROM teachers WHERE user_id=:uid LIMIT 1');
 $stmt->execute(['uid'=>currentUser()['id']]);$teacherId=(int)$stmt->fetchColumn();
 $stmt=campusDb()->prepare('SELECT DISTINCT class_id,subject_id FROM teacher_assignments WHERE teacher_id=:tid AND status="active"');
 $stmt->execute(['tid'=>$teacherId]);$assignments=$stmt->fetchAll();
 $assignedClassIds=array_values(array_unique(array_map(fn($r)=>(int)$r['class_id'],$assignments)));
 $assignedSubjectIds=array_values(array_unique(array_map(fn($r)=>(int)$r['subject_id'],$assignments)));
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{if(trim($_POST['title']??'')===''||trim($_POST['content']??'')==='')throw new RuntimeException('Title and content are required.');
 if($teacherId!==null&&(!in_array((int)$_POST['class_id'],$assignedClassIds,true)||($_POST['subject_id']&& !in_array((int)$_POST['subject_id'],$assignedSubjectIds,true))))throw new RuntimeException('You can only publish entries for your assigned classes and subjects.');
 $stmt=campusDb()->prepare('INSERT INTO diary_entries(class_id,subject_id,title,content,due_date,created_by) VALUES(:class,:subject,:title,:content,:due,:created)');
 $stmt->execute(['class'=>$_POST['class_id']?:null,'subject'=>$_POST['subject_id']?:null,'title'=>trim($_POST['title']),'content'=>trim($_POST['content']),'due'=>$_POST['due_date']?:null,'created'=>currentUser()['id']]);logActivity('Diary entry created','Academic',(string)campusDb()->lastInsertId());$message='Diary entry published.';
 }catch(Throwable $e){$error=$e->getMessage();}
}
if($teacherId){
 $cp=implode(',',array_fill(0,count($assignedClassIds),'?'));$sp=implode(',',array_fill(0,count($assignedSubjectIds),'?'));
 $stmt=campusDb()->prepare("SELECT id,name FROM classes WHERE id IN ($cp) ORDER BY name");$stmt->execute($assignedClassIds);$classes=$stmt->fetchAll();
 $stmt=campusDb()->prepare("SELECT id,name FROM subjects WHERE id IN ($sp) ORDER BY name");$stmt->execute($assignedSubjectIds);$subjects=$stmt->fetchAll();
 $stmt=campusDb()->prepare("SELECT d.*,c.name class_name,s.name subject_name,u.name teacher_name FROM diary_entries d LEFT JOIN classes c ON c.id=d.class_id LEFT JOIN subjects s ON s.id=d.subject_id LEFT JOIN users u ON u.id=d.created_by WHERE d.created_by=? OR d.class_id IN ($cp) ORDER BY d.created_at DESC LIMIT 100");
 $params=array_merge([currentUser()['id']],$assignedClassIds);$stmt->execute($params);$rows=$stmt->fetchAll();
}else{
 $classes=campusDb()->query('SELECT id,name FROM classes ORDER BY name')->fetchAll();$subjects=campusDb()->query('SELECT id,name FROM subjects ORDER BY name')->fetchAll();
 $rows=campusDb()->query('SELECT d.*,c.name class_name,s.name subject_name,u.name teacher_name FROM diary_entries d LEFT JOIN classes c ON c.id=d.class_id LEFT JOIN subjects s ON s.id=d.subject_id LEFT JOIN users u ON u.id=d.created_by ORDER BY d.created_at DESC LIMIT 100')->fetchAll();
}
$pageTitle='Digital Diary';$activePage='diary';
require __DIR__.'/../../includes/header.php';
if($teacherId){$portalRole='teacher';require __DIR__.'/../../includes/role_sidebar.php';}else{require __DIR__.'/../../includes/sidebar.php';}
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Academic communication</p><h1>Digital Diary</h1></div></header><section class="module-content"><?php if($message):?><div class="alert alert-success"><?=$message?></div><?php endif;if($error):?><div class="alert alert-error"><?=htmlspecialchars($error)?></div><?php endif;?>
<div class="analytics-grid" style="grid-template-columns:360px 1fr"><article class="panel" style="padding:18px"><div class="panel-header"><div><p>Homework / notice</p><h2>Create diary entry</h2></div></div><form method="post" style="display:flex;flex-direction:column;gap:10px;margin-top:14px"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><label>Title<input name="title" required style="width:100%;height:42px;border:1px solid var(--line);border-radius:8px;padding:0 10px"></label><label>Class<select name="class_id" style="width:100%;height:42px;border:1px solid var(--line);border-radius:8px"><option value="">All classes</option><?php foreach($classes as $c):?><option value="<?=$c['id']?>"><?=htmlspecialchars($c['name'])?></option><?php endforeach;?></select></label><label>Subject<select name="subject_id" style="width:100%;height:42px;border:1px solid var(--line);border-radius:8px"><option value="">General</option><?php foreach($subjects as $s):?><option value="<?=$s['id']?>"><?=htmlspecialchars($s['name'])?></option><?php endforeach;?></select></label><label>Due date<input type="date" name="due_date" style="width:100%;height:42px;border:1px solid var(--line);border-radius:8px;padding:0 10px"></label><label>Message<textarea name="content" required rows="7" style="width:100%;border:1px solid var(--line);border-radius:8px;padding:10px"></textarea></label><button class="btn btn-primary" type="submit">Publish diary entry</button></form></article><article class="panel table-panel-full"><div class="panel-header" style="padding:18px"><div><p>Recent entries</p><h2>Class diary</h2></div></div><?php if($rows):?><div style="padding:0 18px 18px"><?php foreach($rows as $r):?><article style="padding:12px 0;border-bottom:1px solid var(--line)"><span class="status-pill"><?=htmlspecialchars($r['class_name']?:'All classes')?></span><h3 style="margin:7px 0 5px;font-size:12px"><?=htmlspecialchars($r['title'])?></h3><p style="margin:0;color:var(--muted);font-size:11px"><?=nl2br(htmlspecialchars($r['content']))?></p><small style="display:block;margin-top:7px;color:var(--muted)"><?=htmlspecialchars($r['subject_name']?:'General')?><?= $r['due_date']?' · Due '.date('d M Y',strtotime($r['due_date'])):''?></small></article><?php endforeach;?></div><?php else:?><div class="empty-state"><i class="fa-solid fa-book-open"></i><strong>No diary entries</strong></div><?php endif;?></article></div></section></main><?php require __DIR__.'/../../includes/footer.php';?>
