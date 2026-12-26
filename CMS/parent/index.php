<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
requireRole(['parent','super_admin','campus_admin']);
$userId=currentUser()['id'];
$children=[];
if(hasRole('parent')){
 $stmt=campusDb()->prepare('SELECT s.* FROM parent_guardian_links pgl JOIN guardians g ON g.id=pgl.guardian_id JOIN student_guardians sg ON sg.guardian_id=g.id JOIN students s ON s.id=sg.student_id WHERE pgl.user_id=:uid');
 $stmt->execute(['uid'=>$userId]);$children=$stmt->fetchAll();
}
$announcements=campusDb()->query("SELECT * FROM announcements WHERE is_published=1 AND audience IN ('all','parents') ORDER BY published_at DESC LIMIT 5")->fetchAll();
$pageTitle='Parent Portal';$activePage='dashboard';$portalRole='parent';
require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/role_sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Parent portal</p><h1>My Children</h1></div></header><section class="dashboard-content"><div class="stats-grid"><article class="stat-card"><div class="stat-icon blue"><i class="fa-solid fa-user-graduate"></i></div><div><p>Linked children</p><strong><?=count($children)?></strong></div></article></div><div class="analytics-grid" style="margin-top:14px"><article class="panel table-panel-full"><div class="panel-header" style="padding:18px"><div><p>Children</p><h2>Academic overview</h2></div></div><?php if($children):?><div class="table-scroll" style="padding:0 18px 18px"><table><thead><tr><th>Student</th><th>Student ID</th><th>Status</th></tr></thead><tbody><?php foreach($children as $c):?><tr><td><strong><?=htmlspecialchars($c['first_name'].' '.$c['last_name'])?></strong></td><td><?=$c['student_number']?></td><td><span class="status-pill"><?=$c['status']?></span></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-link"></i><strong>No children linked to this account</strong></div><?php endif;?></article><article class="panel" style="padding:18px"><div class="panel-header"><div><p>Campus</p><h2>Announcements</h2></div></div><?php if($announcements):?><div style="margin-top:10px"><?php foreach($announcements as $a):?><article style="padding:10px 0;border-bottom:1px solid var(--line)"><strong style="font-size:11px"><?=htmlspecialchars($a['title'])?></strong><p style="margin:5px 0;color:var(--muted);font-size:10px"><?=htmlspecialchars(mb_substr($a['content'],0,140))?></p></article><?php endforeach;?></div><?php else:?><div class="empty-state"><i class="fa-solid fa-bullhorn"></i><strong>No announcements</strong></div><?php endif;?></article></div></section></main><?php require __DIR__.'/../includes/footer.php';?>
