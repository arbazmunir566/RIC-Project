<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
requireRole(['student','super_admin','campus_admin']);
$rows=campusDb()->query("SELECT * FROM announcements WHERE is_published=1 AND audience IN ('all','students') ORDER BY published_at DESC LIMIT 100")->fetchAll();
$pageTitle='Announcements';$activePage='announcements';$portalRole='student';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/role_sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Student portal</p><h1>Announcements</h1></div></header><section class="module-content"><div class="panel table-panel-full"><?php if($rows):?><div style="padding:18px"><?php foreach($rows as $r):?><article style="padding:14px 0;border-bottom:1px solid var(--line)"><h3 style="margin:0 0 6px;font-size:12px"><?=htmlspecialchars($r['title'])?></h3><p style="margin:0;color:var(--muted);font-size:11px"><?=nl2br(htmlspecialchars($r['content']))?></p></article><?php endforeach;?></div><?php else:?><div class="empty-state"><i class="fa-solid fa-bullhorn"></i><strong>No announcements</strong></div><?php endif;?></div></section></main><?php require __DIR__.'/../includes/footer.php';?>
