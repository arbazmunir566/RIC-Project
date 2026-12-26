<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
requireRole(['parent','super_admin','campus_admin']);
$rows=[];$uid=currentUser()['id'];
if(hasRole('parent')){
$sql='SELECT sf.*,s.student_number,s.first_name,s.last_name FROM student_fees sf JOIN students s ON s.id=sf.student_id JOIN student_guardians sg ON sg.student_id=s.id JOIN guardians g ON g.id=sg.guardian_id JOIN parent_guardian_links pgl ON pgl.guardian_id=g.id WHERE pgl.user_id=:uid ORDER BY sf.due_date DESC';
$stmt=campusDb()->prepare($sql);$stmt->execute(['uid'=>$uid]);$rows=$stmt->fetchAll();}
$pageTitle='Fee Records';$activePage='fees';$portalRole='parent';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/role_sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Parent portal</p><h1>Fee Records</h1></div></header><section class="module-content"><div class="panel table-panel-full"><?php if($rows):?><div class="table-scroll" style="padding:18px"><table><thead><tr><th>Child</th><th>Month</th><th>Due</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><strong><?=htmlspecialchars($r['first_name'].' '.$r['last_name'])?></strong><small><?=htmlspecialchars($r['student_number'])?></small></td><td><?=$r['fee_month']?></td><td>Rs. <?=number_format((float)$r['amount_due'],0)?></td><td>Rs. <?=number_format((float)$r['amount_paid'],0)?></td><td>Rs. <?=number_format((float)$r['amount_due']-(float)$r['amount_paid'],0)?></td><td><span class="status-pill <?=$r['status']=='paid'?'paid':'pending'?>"><?=ucwords(str_replace('_',' ',htmlspecialchars($r['status'])))?></span></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-coins"></i><strong>No linked fee records</strong></div><?php endif;?></div></section></main><?php require __DIR__.'/../includes/footer.php';?>
