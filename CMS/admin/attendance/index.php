<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin','campus_admin','teacher']);
verifyCsrf();
$message=$error='';$date=$_POST['attendance_date']??$_GET['date']??date('Y-m-d');
$teacherId=null;
$assignedClassIds=[];
if(hasRole('teacher')&&!hasRole('super_admin')&&!hasRole('campus_admin')){
 $stmt=campusDb()->prepare('SELECT id FROM teachers WHERE user_id=:uid LIMIT 1');
 $stmt->execute(['uid'=>currentUser()['id']]);$teacherId=(int)$stmt->fetchColumn();
 $stmt=campusDb()->prepare('SELECT DISTINCT class_id FROM teacher_assignments WHERE teacher_id=:tid AND status="active"');
 $stmt->execute(['tid'=>$teacherId]);$assignedClassIds=array_map('intval',array_column($stmt->fetchAll(),'class_id'));
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{$db=campusDb();$db->beginTransaction();$stmt=$db->prepare('INSERT INTO student_attendance(student_id,class_id,section_id,attendance_date,status,remarks) VALUES(:student,:class,:section,:date,:status,:remarks) ON DUPLICATE KEY UPDATE status=VALUES(status),remarks=VALUES(remarks),section_id=VALUES(section_id)');
 if($teacherId&&!in_array((int)$_POST['class_id'],$assignedClassIds,true))throw new RuntimeException('You can only mark attendance for your assigned classes.');
 foreach(($_POST['status']??[]) as $studentId=>$status){
  $stmt->execute(['student'=>$studentId,'class'=>(int)$_POST['class_id'],'section'=>$_POST['section_id']?:null,'date'=>$date,'status'=>$status,'remarks'=>trim($_POST['remarks'][$studentId]??'')]);
 }$db->commit();logActivity('Attendance saved','Attendance',$date,['class_id'=>(int)$_POST['class_id'],'count'=>count($_POST['status']??[])]);$message='Attendance saved successfully.';
 }catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();$error=$e->getMessage();}
}
if($teacherId){
 $placeholders=$assignedClassIds?implode(',',array_fill(0,count($assignedClassIds),'?')):'0';
 $stmt=campusDb()->prepare("SELECT DISTINCT c.id,c.name FROM classes c WHERE c.id IN ($placeholders) ORDER BY c.name");
 $stmt->execute($assignedClassIds);$classes=$stmt->fetchAll();
}else{
 $classes=campusDb()->query('SELECT id,name FROM classes ORDER BY name')->fetchAll();
}
$students=[];
$classId=(int)($_GET['class_id']??($_POST['class_id']??0));
if($classId){
 if($teacherId&&!in_array($classId,$assignedClassIds,true)){$students=[];}
 else{
  $stmt=campusDb()->prepare('SELECT s.id,s.student_number,s.first_name,s.last_name FROM students s JOIN enrollments e ON e.student_id=s.id WHERE s.status="active" AND e.status="active" AND e.class_id=:cid ORDER BY s.first_name');
  $stmt->execute(['cid'=>$classId]);$students=$stmt->fetchAll();
 }
}
$attendance=[];$classId=(int)($_GET['class_id']??($_POST['class_id']??0));
if($classId&&$students){$stmt=campusDb()->prepare('SELECT student_id,status,remarks FROM student_attendance WHERE class_id=:cid AND attendance_date=:date');$stmt->execute(['cid'=>$classId,'date'=>$date]);foreach($stmt->fetchAll() as $r)$attendance[$r['student_id']]=$r;}
$pageTitle='Attendance';
$activePage='attendance';
require __DIR__.'/../../includes/header.php';
if($teacherId){$portalRole='teacher';require __DIR__.'/../../includes/role_sidebar.php';}
else{require __DIR__.'/../../includes/sidebar.php';}
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Academic management</p><h1>Daily Attendance</h1></div></header><section class="module-content"><?php if($message):?><div class="alert alert-success"><?=$message?></div><?php endif;if($error):?><div class="alert alert-error"><?=htmlspecialchars($error)?></div><?php endif;?>
<form method="get" class="filter-form panel" style="padding:12px;margin-bottom:14px"><label style="font-size:10px;font-weight:700">Class<select name="class_id" required style="margin-left:7px;height:38px"><option value="">Select</option><?php foreach($classes as $c):?><option value="<?=$c['id']?>" <?=$classId==$c['id']?'selected':''?>><?=htmlspecialchars($c['name'])?></option><?php endforeach;?></select></label><label style="font-size:10px;font-weight:700">Date<input type="date" name="date" value="<?=htmlspecialchars($date)?>" style="height:38px;margin-left:7px;border:1px solid var(--line);border-radius:7px"></label><button class="btn" type="submit" style="height:38px;border:1px solid var(--line)">Load register</button></form>
<form method="post"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="class_id" value="<?=$classId?>"><input type="hidden" name="attendance_date" value="<?=htmlspecialchars($date)?>">
<div class="panel table-panel-full"><div class="panel-header" style="padding:18px 18px 0"><div><p><?=htmlspecialchars($date)?></p><h2>Student Register</h2></div><button class="btn btn-primary" type="submit" style="height:38px;padding:0 14px" <?=$classId?'':'disabled'?>>Save attendance</button></div><?php if($students&&$classId):?><div class="table-scroll" style="padding:0 18px 18px"><table><thead><tr><th>Student</th><th>Student ID</th><th>Status</th><th>Remarks</th></tr></thead><tbody><?php foreach($students as $s):$current=$attendance[$s['id']]['status']??'present';?><tr><td><strong><?=htmlspecialchars($s['first_name'].' '.$s['last_name'])?></strong></td><td><?=htmlspecialchars($s['student_number'])?></td><td><select name="status[<?=$s['id']?>]" style="height:36px;border:1px solid var(--line);border-radius:7px"><?php foreach(['present','absent','late','leave'] as $st):?><option <?=$current==$st?'selected':''?>><?=$st?></option><?php endforeach;?></select></td><td><input name="remarks[<?=$s['id']?>]" value="<?=htmlspecialchars($attendance[$s['id']]['remarks']??'')?>" style="height:36px;width:180px;border:1px solid var(--line);border-radius:7px;padding:0 8px"></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-calendar-check"></i><strong>Select a class to load attendance</strong></div><?php endif;?></div></form>
</section></main><?php require __DIR__.'/../../includes/footer.php';?>
