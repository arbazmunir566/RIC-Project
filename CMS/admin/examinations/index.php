<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin','campus_admin','teacher']);
verifyCsrf();$message=$error='';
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
 try{$action=$_POST['action']??'';$db=campusDb();
 if($action==='exam'){
  if($teacherId)throw new RuntimeException('Teachers cannot create examinations. They can enter marks for assigned subjects.');
  if(trim($_POST['name']??'')==='')throw new RuntimeException('Examination name is required.');
  $stmt=$db->prepare('INSERT INTO exams(name,academic_year_id,class_id,exam_date,status) VALUES(:name,(SELECT id FROM academic_years WHERE is_current=1 LIMIT 1),:class,:date,:status)');
  $stmt->execute(['name'=>trim($_POST['name']),'class'=>$_POST['class_id']?:null,'date'=>$_POST['exam_date']?:null,'status'=>$_POST['status']??'draft']);logActivity('Examination created','Examinations',(string)$db->lastInsertId());$message='Examination created.';
 }elseif($action==='mark'){
   if($teacherId&&!in_array((int)$_POST['subject_id'],$assignedSubjectIds,true))throw new RuntimeException('You can only enter marks for your assigned subjects.');
  $db->beginTransaction();$stmt=$db->prepare('INSERT INTO marks(exam_id,student_id,subject_id,obtained_marks,max_marks,remarks) VALUES(:exam,:student,:subject,:obtained,:max,:remarks) ON DUPLICATE KEY UPDATE obtained_marks=VALUES(obtained_marks),max_marks=VALUES(max_marks),remarks=VALUES(remarks)');
  foreach(($_POST['obtained']??[]) as $studentId=>$obtained){if($obtained==='')continue;$stmt->execute(['exam'=>(int)$_POST['exam_id'],'student'=>(int)$studentId,'subject'=>(int)$_POST['subject_id'],'obtained'=>(float)$obtained,'max'=>(float)$_POST['max_marks'],'remarks'=>trim($_POST['remarks'][$studentId]??'')]);}$db->commit();logActivity('Marks entered','Examinations',(string)$_POST['exam_id']);$message='Marks saved successfully.';
 }}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();$error=$e->getMessage();}
}
if($teacherId){
 $classPlaceholders=$assignedClassIds?implode(',',array_fill(0,count($assignedClassIds),'?')):'0';
 $subjectPlaceholders=$assignedSubjectIds?implode(',',array_fill(0,count($assignedSubjectIds),'?')):'0';
 $stmt=campusDb()->prepare("SELECT id,name FROM classes WHERE id IN ($classPlaceholders) ORDER BY name");$stmt->execute($assignedClassIds);$classes=$stmt->fetchAll();
 $stmt=campusDb()->prepare("SELECT id,name FROM subjects WHERE id IN ($subjectPlaceholders) ORDER BY name");$stmt->execute($assignedSubjectIds);$subjects=$stmt->fetchAll();
 $stmt=campusDb()->prepare("SELECT e.*,c.name class_name FROM exams e LEFT JOIN classes c ON c.id=e.class_id WHERE e.class_id IN ($classPlaceholders) OR e.class_id IS NULL ORDER BY e.id DESC");$stmt->execute($assignedClassIds);$exams=$stmt->fetchAll();
}else{
 $classes=campusDb()->query('SELECT id,name FROM classes ORDER BY name')->fetchAll();
 $subjects=campusDb()->query('SELECT id,name FROM subjects ORDER BY name')->fetchAll();
 $exams=campusDb()->query('SELECT e.*,c.name class_name FROM exams e LEFT JOIN classes c ON c.id=e.class_id ORDER BY e.id DESC')->fetchAll();
}
$students=[];
if($teacherId){
 if($assignedClassIds){
  $placeholders=implode(',',array_fill(0,count($assignedClassIds),'?'));
  $stmt=campusDb()->prepare("SELECT DISTINCT s.id,s.student_number,s.first_name,s.last_name FROM students s JOIN enrollments e ON e.student_id=s.id WHERE s.status='active' AND e.status='active' AND e.class_id IN ($placeholders) ORDER BY s.first_name");
  $stmt->execute($assignedClassIds);$students=$stmt->fetchAll();
 }
}else{$students=campusDb()->query('SELECT id,student_number,first_name,last_name FROM students WHERE status="active" ORDER BY first_name')->fetchAll();}
$pageTitle='Examinations';
$activePage='examinations';
require __DIR__.'/../../includes/header.php';
if($teacherId){$portalRole='teacher';require __DIR__.'/../../includes/role_sidebar.php';}else{require __DIR__.'/../../includes/sidebar.php';}
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Academic management</p><h1>Examinations</h1></div><?php if(!$teacherId):?><div class="topbar-actions"><button class="btn btn-primary" id="openExamForm" style="height:40px;padding:0 14px"><i class="fa-solid fa-plus"></i> Create exam</button></div><?php endif;?></header><section class="module-content"><?php if($message):?><div class="alert alert-success"><?=$message?></div><?php endif;if($error):?><div class="alert alert-error"><?=htmlspecialchars($error)?></div><?php endif;?>
<div class="analytics-grid" style="grid-template-columns:1fr 390px"><article class="panel table-panel-full"><div class="panel-header" style="padding:18px 18px 0"><div><p>Examination program</p><h2>Scheduled examinations</h2></div></div><?php if($exams):?><div class="table-scroll" style="padding:0 18px 18px"><table><thead><tr><th>Exam</th><th>Class</th><th>Date</th><th>Status</th></tr></thead><tbody><?php foreach($exams as $e):?><tr><td><strong><?=htmlspecialchars($e['name'])?></strong></td><td><?=htmlspecialchars($e['class_name']?:'All classes')?></td><td><?= $e['exam_date']?date('d M Y',strtotime($e['exam_date'])):'-'?></td><td><span class="status-pill"><?=ucfirst($e['status'])?></span></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-square-poll-vertical"></i><strong>No examinations created</strong></div><?php endif;?></article>
<article class="panel" style="padding:18px"><div class="panel-header"><div><p>Marks entry</p><h2>Enter subject marks</h2></div></div><form method="post" style="display:flex;flex-direction:column;gap:10px;margin-top:14px"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="action" value="mark"><label>Examination<select name="exam_id" required style="width:100%;height:40px;border:1px solid var(--line);border-radius:8px"><?php foreach($exams as $e):?><option value="<?=$e['id']?>"><?=htmlspecialchars($e['name'])?></option><?php endforeach;?></select></label><label>Subject<select name="subject_id" required style="width:100%;height:40px;border:1px solid var(--line);border-radius:8px"><?php foreach($subjects as $s):?><option value="<?=$s['id']?>"><?=htmlspecialchars($s['name'])?></option><?php endforeach;?></select></label><label>Maximum marks<input type="number" name="max_marks" value="100" min="1" step="0.01" required style="width:100%;height:40px;border:1px solid var(--line);border-radius:8px;padding:0 10px"></label><?php if($exams&&$subjects):?><div style="max-height:260px;overflow:auto"><?php foreach($students as $s):?><div style="display:grid;grid-template-columns:1fr 90px;gap:8px;align-items:center;padding:6px 0;border-bottom:1px solid var(--line)"><strong style="font-size:10px"><?=htmlspecialchars($s['first_name'].' '.$s['last_name'])?></strong><input type="number" name="obtained[<?=$s['id']?>]" placeholder="Marks" step="0.01" style="height:36px;border:1px solid var(--line);border-radius:7px;padding:0 7px"></div><?php endforeach;?></div><button class="btn btn-primary" type="submit" style="height:42px">Save marks</button><?php endif;?></form></article></div></section></main>
<dialog id="examDialog" class="module-dialog"><form method="post" class="dialog-form"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="action" value="exam"><div class="dialog-header"><div><p>Examination setup</p><h2>Create examination</h2></div><button type="button" class="icon-btn" onclick="examDialog.close()">×</button></div><div class="form-grid"><label class="span-2">Name *<input name="name" required></label><label>Class<select name="class_id"><option value="">All classes</option><?php foreach($classes as $c):?><option value="<?=$c['id']?>"><?=htmlspecialchars($c['name'])?></option><?php endforeach;?></select></label><label>Exam date<input type="date" name="exam_date"></label><label>Status<select name="status"><option value="draft">Draft</option><option value="published">Published</option><option value="completed">Completed</option></select></label></div><div class="dialog-actions"><button type="button" class="btn" onclick="examDialog.close()">Cancel</button><button class="btn btn-primary" type="submit">Create exam</button></div></form></dialog><script>const examDialog=document.getElementById('examDialog');document.getElementById('openExamForm').onclick=()=>examDialog.showModal()</script><?php require __DIR__.'/../../includes/footer.php';?>
