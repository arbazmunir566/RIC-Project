<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
requireRole(['parent','super_admin','campus_admin']);
$children=[];$uid=currentUser()['id'];
if(hasRole('parent')){$stmt=campusDb()->prepare('SELECT s.* FROM parent_guardian_links pgl JOIN guardians g ON g.id=pgl.guardian_id JOIN student_guardians sg ON sg.guardian_id=g.id JOIN students s ON s.id=sg.student_id WHERE pgl.user_id=:uid');$stmt->execute(['uid'=>$uid]);$children=$stmt->fetchAll();}
$pageTitle='My Children';$activePage='children';$portalRole='parent';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/role_sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Parent portal</p><h1>My Children</h1></div></header><section class="module-content"><div class="panel table-panel-full"><?php if($children):?><div class="table-scroll" style="padding:18px"><table><thead><tr><th>Student</th><th>Student ID</th><th>Phone</th><th>Status</th></tr></thead><tbody><?php foreach($children as $c):?><tr><td><strong><?=htmlspecialchars($c['first_name'].' '.$c['last_name'])?></strong></td><td><?=htmlspecialchars($c['student_number'])?></td><td><?=htmlspecialchars($c['phone']?:'-')?></td><td><span class="status-pill"><?=ucfirst($c['status'])?></span></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-user-graduate"></i><strong>No children linked to this account</strong></div><?php endif;?></div></section></main><?php require __DIR__.'/../includes/footer.php';?>
