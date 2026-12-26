<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin','campus_admin','teacher']);
$studentId=(int)($_GET['student_id']??0);
$teacherId=null;$assignedClassIds=[];$assignedSubjectIds=[];
if(hasRole('teacher')&&!hasRole('super_admin')&&!hasRole('campus_admin')){
 $stmt=campusDb()->prepare('SELECT id FROM teachers WHERE user_id=:uid LIMIT 1');
 $stmt->execute(['uid'=>currentUser()['id']]);$teacherId=(int)$stmt->fetchColumn();
 $stmt=campusDb()->prepare('SELECT DISTINCT class_id,subject_id FROM teacher_assignments WHERE teacher_id=:tid AND status="active"');
 $stmt->execute(['tid'=>$teacherId]);$assignments=$stmt->fetchAll();
 $assignedClassIds=array_values(array_unique(array_map(fn($r)=>(int)$r['class_id'],$assignments)));
 $assignedSubjectIds=array_values(array_unique(array_map(fn($r)=>(int)$r['subject_id'],$assignments)));
}
if($teacherId&&$assignedClassIds){
 $cp=implode(',',array_fill(0,count($assignedClassIds),'?'));
 $stmt=campusDb()->prepare("SELECT DISTINCT s.id,s.student_number,s.first_name,s.last_name FROM students s JOIN enrollments e ON e.student_id=s.id WHERE s.status='active' AND e.status='active' AND e.class_id IN ($cp) ORDER BY s.first_name");
 $stmt->execute($assignedClassIds);$students=$stmt->fetchAll();
 $stmt=campusDb()->prepare("SELECT id,name FROM exams WHERE class_id IN ($cp) OR class_id IS NULL ORDER BY id DESC");
 $stmt->execute($assignedClassIds);$exams=$stmt->fetchAll();
}else{
 $exams=campusDb()->query('SELECT id,name FROM exams ORDER BY id DESC')->fetchAll();
 $students=campusDb()->query('SELECT id,student_number,first_name,last_name FROM students WHERE status="active" ORDER BY first_name')->fetchAll();
}
$marks=[];$selected=null;
if($studentId){
 if($teacherId&&$students){
  $allowed=array_column($students,'id');
  if(!in_array($studentId,$allowed,true)){ $selected=null;$marks=[];} else {
   $sp=implode(',',array_fill(0,count($assignedSubjectIds),'?'));
   $params=array_merge([$studentId],$assignedSubjectIds);
   $stmt=campusDb()->prepare("SELECT m.*,s.name subject_name,e.name exam_name FROM marks m JOIN subjects s ON s.id=m.subject_id JOIN exams e ON e.id=m.exam_id WHERE m.student_id=? AND m.subject_id IN ($sp) ORDER BY m.exam_id DESC,s.name");
   $stmt->execute($params);$marks=$stmt->fetchAll();
   $stmt=campusDb()->prepare('SELECT * FROM students WHERE id=:id');$stmt->execute(['id'=>$studentId]);$selected=$stmt->fetch();
  }
 }else{
  $stmt=campusDb()->prepare('SELECT m.*,s.name subject_name,e.name exam_name FROM marks m JOIN subjects s ON s.id=m.subject_id JOIN exams e ON e.id=m.exam_id WHERE m.student_id=:sid ORDER BY m.exam_id DESC,s.name');
  $stmt->execute(['sid'=>$studentId]);$marks=$stmt->fetchAll();$stmt=campusDb()->prepare('SELECT * FROM students WHERE id=:id');$stmt->execute(['id'=>$studentId]);$selected=$stmt->fetch();
 }
}
$pageTitle='Results';$activePage='results';
require __DIR__.'/../../includes/header.php';
if($teacherId){$portalRole='teacher';require __DIR__.'/../../includes/role_sidebar.php';}else{require __DIR__.'/../../includes/sidebar.php';}
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Academic records</p><h1>Examination Results</h1></div></header><section class="module-content"><form method="get" class="filter-form panel" style="padding:12px;margin-bottom:14px"><label style="font-size:10px;font-weight:700">Student<select name="student_id" required style="margin-left:7px;height:38px"><option value="">Select</option><?php foreach($students as $s):?><option value="<?=$s['id']?>" <?=$studentId==$s['id']?'selected':''?>><?=htmlspecialchars($s['student_number'].' - '.$s['first_name'].' '.$s['last_name'])?></option><?php endforeach;?></select></label><button class="btn" type="submit" style="height:38px;border:1px solid var(--line)">View result card</button></form><div class="panel table-panel-full"><?php if($selected):?><div class="panel-header" style="padding:18px"><div><p>Student result card</p><h2><?=htmlspecialchars($selected['first_name'].' '.$selected['last_name'])?></h2></div><strong><?=htmlspecialchars($selected['student_number'])?></strong></div><?php if($marks):?><div class="table-scroll" style="padding:0 18px 18px"><table><thead><tr><th>Examination</th><th>Subject</th><th>Obtained</th><th>Maximum</th><th>Percentage</th></tr></thead><tbody><?php foreach($marks as $m):$pct=(float)$m['obtained_marks']/((float)$m['max_marks']?:1)*100?><tr><td><?=htmlspecialchars($m['exam_name'])?></td><td><?=htmlspecialchars($m['subject_name'])?></td><td><strong><?=number_format((float)$m['obtained_marks'],1)?></strong></td><td><?=number_format((float)$m['max_marks'],1)?></td><td><?=number_format($pct,1)?>%</td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-award"></i><strong>No published marks for this student</strong></div><?php endif;else:?><div class="empty-state"><i class="fa-solid fa-user-graduate"></i><strong>Select a student</strong></div><?php endif;?></div></section></main><?php require __DIR__.'/../../includes/footer.php';?>
