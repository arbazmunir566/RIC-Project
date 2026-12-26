<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
requireRole(['student','super_admin','campus_admin']);
$announcements=campusDb()->query("SELECT * FROM announcements WHERE is_published=1 AND audience IN ('all','students') ORDER BY published_at DESC LIMIT 5")->fetchAll();
$student=$dbStudent=null;
if(hasRole('student')){
 $stmt=campusDb()->prepare('SELECT s.* FROM user_student_links l JOIN students s ON s.id=l.student_id WHERE l.user_id=:uid LIMIT 1');
 $stmt->execute(['uid'=>currentUser()['id']]);$student=$stmt->fetch();
}
$diary=campusDb()->query('SELECT d.*,c.name class_name,s.name subject_name FROM diary_entries d LEFT JOIN classes c ON c.id=d.class_id LEFT JOIN subjects s ON s.id=d.subject_id ORDER BY d.created_at DESC LIMIT 5')->fetchAll();
$pageTitle='Student Portal';$activePage='dashboard';$portalRole='student';
require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/role_sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Student portal</p><h1>Student Dashboard</h1></div></header><section class="dashboard-content"><div class="analytics-grid"><article class="panel table-panel-full"><div class="panel-header" style="padding:18px"><div><p>Latest</p><h2>Digital diary</h2></div></div><?php if($diary):?><div style="padding:0 18px 18px"><?php foreach($diary as $d):?><article style="padding:12px 0;border-bottom:1px solid var(--line)"><strong style="font-size:11px"><?=htmlspecialchars($d['title'])?></strong><p style="margin:5px 0;color:var(--muted);font-size:10px"><?=htmlspecialchars(mb_substr($d['content'],0,160))?></p></article><?php endforeach;?></div><?php else:?><div class="empty-state"><i class="fa-solid fa-book-open"></i><strong>No diary entries</strong></div><?php endif;?></article><article class="panel table-panel-full"><div class="panel-header" style="padding:18px"><div><p>Campus</p><h2>Announcements</h2></div></div><?php if($announcements):?><div style="padding:0 18px 18px"><?php foreach($announcements as $a):?><article style="padding:12px 0;border-bottom:1px solid var(--line)"><strong style="font-size:11px"><?=htmlspecialchars($a['title'])?></strong><p style="margin:5px 0;color:var(--muted);font-size:10px"><?=htmlspecialchars(mb_substr($a['content'],0,160))?></p></article><?php endforeach;?></div><?php else:?><div class="empty-state"><i class="fa-solid fa-bullhorn"></i><strong>No announcements</strong></div><?php endif;?></article></div></section></main><?php require __DIR__.'/../includes/footer.php';?>
