<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
requireRole(['student','super_admin','campus_admin']);
$student=null;
if(hasRole('student')){$stmt=campusDb()->prepare('SELECT s.* FROM user_student_links l JOIN students s ON s.id=l.student_id WHERE l.user_id=:uid LIMIT 1');$stmt->execute(['uid'=>currentUser()['id']]);$student=$stmt->fetch();}
$rows=[];if($student){$stmt=campusDb()->prepare('SELECT * FROM student_attendance WHERE student_id=:sid ORDER BY attendance_date DESC LIMIT 100');$stmt->execute(['sid'=>$student['id']]);$rows=$stmt->fetchAll();}
$pageTitle='My Attendance';$activePage='attendance';$portalRole='student';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/role_sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Student portal</p><h1>My Attendance</h1></div></header><section class="module-content"><div class="panel table-panel-full"><div class="panel-header" style="padding:18px"><div><p>Attendance history</p><h2><?= $student?htmlspecialchars($student['first_name'].' '.$student['last_name']):'Student account not linked'?></h2></div></div><?php if($rows):?><div class="table-scroll" style="padding:0 18px 18px"><table><thead><tr><th>Date</th><th>Status</th><th>Remarks</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=date('d M Y',strtotime($r['attendance_date']))?></td><td><span class="status-pill <?=htmlspecialchars($r['status'])?>"><?=ucfirst($r['status'])?></span></td><td><?=htmlspecialchars($r['remarks']?:'-')?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-calendar-check"></i><strong>No attendance records available</strong></div><?php endif;?></div></section></main><?php require __DIR__.'/../includes/footer.php';?>
