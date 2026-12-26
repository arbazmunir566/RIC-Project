<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
requireRole(['teacher','super_admin','campus_admin']);
$db=campusDb();
$teacherId=0;$assigned=[];
$stmt=$db->prepare('SELECT id FROM teachers WHERE user_id=:uid LIMIT 1');
$stmt->execute(['uid'=>currentUser()['id']]);$teacherId=(int)$stmt->fetchColumn();
if($teacherId){
 $stmt=$db->prepare('SELECT ta.*,c.name class_name,s.name subject_name FROM teacher_assignments ta LEFT JOIN classes c ON c.id=ta.class_id LEFT JOIN subjects s ON s.id=ta.subject_id WHERE ta.teacher_id=:tid AND ta.status="active" ORDER BY c.name,s.name');
 $stmt->execute(['tid'=>$teacherId]);$assigned=$stmt->fetchAll();
}
$stats=['attendance'=>0,'exams'=>count($assigned),'diary'=>0,'students'=>0];
$diary=[];
if($teacherId&&$assigned){
 $classIds=array_values(array_unique(array_map(fn($r)=>(int)$r['class_id'],$assigned)));
 $placeholders=implode(',',array_fill(0,count($classIds),'?'));
 $stmt=$db->prepare("SELECT COUNT(*) FROM student_attendance sa WHERE sa.attendance_date=CURDATE() AND sa.class_id IN ($placeholders)");
 $stmt->execute($classIds);$stats['attendance']=(int)$stmt->fetchColumn();
 $stmt=$db->prepare("SELECT COUNT(DISTINCT s.id) FROM students s JOIN enrollments e ON e.student_id=s.id WHERE s.status='active' AND e.status='active' AND e.class_id IN ($placeholders)");
 $stmt->execute($classIds);$stats['students']=(int)$stmt->fetchColumn();
 $stmt=$db->prepare("SELECT d.*,c.name class_name,s.name subject_name FROM diary_entries d LEFT JOIN classes c ON c.id=d.class_id LEFT JOIN subjects s ON s.id=d.subject_id WHERE d.class_id IN ($placeholders) OR d.class_id IS NULL ORDER BY d.created_at DESC LIMIT 6");
 $stmt->execute($classIds);$diary=$stmt->fetchAll();$stats['diary']=count($diary);
}
$pageTitle='Teacher Dashboard';$activePage='dashboard';$portalRole='teacher';
require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/role_sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Teacher portal</p><h1>Teaching Workspace</h1></div><div class="topbar-actions"><a class="btn btn-primary" href="<?=BASE_URL?>/admin/attendance/index.php" style="height:40px;padding:10px 14px"><i class="fa-solid fa-calendar-check"></i> Mark attendance</a></div></header><section class="dashboard-content"><div class="stats-grid"><article class="stat-card"><div class="stat-icon teal"><i class="fa-solid fa-calendar-check"></i></div><div><p>Today's records</p><strong><?=$stats['attendance']?></strong></div></article><article class="stat-card"><div class="stat-icon blue"><i class="fa-solid fa-user-graduate"></i></div><div><p>Active students</p><strong><?=$stats['students']?></strong></div></article><article class="stat-card"><div class="stat-icon violet"><i class="fa-solid fa-square-poll-vertical"></i></div><div><p>Examinations</p><strong><?=$stats['exams']?></strong></div></article><article class="stat-card"><div class="stat-icon orange"><i class="fa-solid fa-book-open"></i></div><div><p>Diary entries</p><strong><?=$stats['diary']?></strong></div></article></div><div class="analytics-grid" style="margin-top:14px"><article class="panel table-panel-full"><div class="panel-header" style="padding:18px"><div><p>My classroom tools</p><h2>Quick actions</h2></div></div><div style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;padding:0 18px 18px"><a class="stat-card" href="<?=BASE_URL?>/admin/attendance/index.php"><i class="fa-solid fa-calendar-check"></i><strong>Attendance</strong></a><a class="stat-card" href="<?=BASE_URL?>/admin/examinations/index.php"><i class="fa-solid fa-square-poll-vertical"></i><strong>Exams & Marks</strong></a><a class="stat-card" href="<?=BASE_URL?>/admin/diary/index.php"><i class="fa-solid fa-book-open"></i><strong>Digital Diary</strong></a><a class="stat-card" href="<?=BASE_URL?>/admin/communication/messages.php"><i class="fa-solid fa-comments"></i><strong>Communication</strong></a></div></article><article class="panel table-panel-full"><div class="panel-header" style="padding:18px"><div><p>Recent</p><h2>Class diary</h2></div></div><?php if($diary):?><div style="padding:0 18px 18px"><?php foreach($diary as $d):?><article style="padding:10px 0;border-bottom:1px solid var(--line)"><strong style="font-size:11px"><?=htmlspecialchars($d['title'])?></strong><p style="margin:4px 0;color:var(--muted);font-size:10px"><?=htmlspecialchars($d['class_name']?:'All classes')?><?= $d['subject_name']?' · '.$d['subject_name']:''?></p></article><?php endforeach;?></div><?php else:?><div class="empty-state"><i class="fa-solid fa-book-open"></i><strong>No diary entries</strong></div><?php endif;?></article></div></section></main><?php require __DIR__.'/../includes/footer.php';?>
