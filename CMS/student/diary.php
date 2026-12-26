<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
requireRole(['student','super_admin','campus_admin']);
$rows=[];$student=null;
if(hasRole('student')){
 $stmt=campusDb()->prepare('SELECT s.* FROM user_student_links l JOIN students s ON s.id=l.student_id WHERE l.user_id=:uid LIMIT 1');
 $stmt->execute(['uid'=>currentUser()['id']]);$student=$stmt->fetch();
}
if($student){
 $stmt=campusDb()->prepare('SELECT d.*,c.name class_name,s.name subject_name FROM diary_entries d LEFT JOIN classes c ON c.id=d.class_id LEFT JOIN subjects s ON s.id=d.subject_id JOIN enrollments e ON e.class_id=d.class_id AND e.student_id=:sid WHERE d.class_id IS NOT NULL ORDER BY d.created_at DESC LIMIT 100');
 $stmt->execute(['sid'=>$student['id']]);$rows=$stmt->fetchAll();
}else{
 $rows=campusDb()->query('SELECT d.*,c.name class_name,s.name subject_name FROM diary_entries d LEFT JOIN classes c ON c.id=d.class_id LEFT JOIN subjects s ON s.id=d.subject_id WHERE d.class_id IS NULL ORDER BY d.created_at DESC LIMIT 100')->fetchAll();
}
$pageTitle='Digital Diary';$activePage='diary';$portalRole='student';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/role_sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Student portal</p><h1>Digital Diary</h1></div></header><section class="module-content"><div class="panel table-panel-full"><div class="panel-header" style="padding:18px"><div><p>Homework & notices</p><h2>Recent diary entries</h2></div></div><?php if($rows):?><div style="padding:0 18px 18px"><?php foreach($rows as $r):?><article style="padding:14px 0;border-bottom:1px solid var(--line)"><span class="status-pill"><?=htmlspecialchars($r['class_name']?:'All classes')?></span><h3 style="margin:7px 0 5px;font-size:12px"><?=htmlspecialchars($r['title'])?></h3><p style="margin:0;color:var(--muted);font-size:11px"><?=nl2br(htmlspecialchars($r['content']))?></p></article><?php endforeach;?></div><?php else:?><div class="empty-state"><i class="fa-solid fa-book-open"></i><strong>No diary entries</strong></div><?php endif;?></div></section></main><?php require __DIR__.'/../includes/footer.php';?>
