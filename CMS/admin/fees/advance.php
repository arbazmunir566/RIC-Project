<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin','campus_admin','accountant']);
verifyCsrf();$message=$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{$studentId=(int)$_POST['student_id'];$amount=(float)$_POST['amount'];
 if($studentId<1||$amount<=0)throw new RuntimeException('Select a student and enter a valid advance amount.');
 $db=campusDb();$db->beginTransaction();
 $stmt=$db->prepare('INSERT INTO advance_balances(student_id,balance) VALUES(:sid,:amount) ON DUPLICATE KEY UPDATE balance=balance+VALUES(balance)');
 $stmt->execute(['sid'=>$studentId,'amount'=>$amount]);$db->commit();
 logActivity('Advance balance received','Finance',(string)$studentId,['amount'=>$amount]);$message='Advance credit recorded.';
 }catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();$error=$e->getMessage();}
}
$students=campusDb()->query('SELECT id,student_number,first_name,last_name FROM students WHERE status="active" ORDER BY first_name')->fetchAll();
$balances=campusDb()->query('SELECT ab.*,s.student_number,s.first_name,s.last_name FROM advance_balances ab JOIN students s ON s.id=ab.student_id ORDER BY ab.updated_at DESC')->fetchAll();
$pageTitle='Advance Balances';require __DIR__.'/../../includes/header.php';require __DIR__.'/../../includes/sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Finance management</p><h1>Advance Balances</h1></div></header><section class="module-content"><?php if($message):?><div class="alert alert-success"><?=$message?></div><?php endif;if($error):?><div class="alert alert-error"><?=htmlspecialchars($error)?></div><?php endif;?>
<div class="analytics-grid" style="grid-template-columns:360px 1fr"><article class="panel" style="padding:18px"><div class="panel-header"><div><p>Parent credit</p><h2>Receive advance</h2></div></div><form method="post" style="display:flex;flex-direction:column;gap:10px;margin-top:14px"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><label>Student<select name="student_id" required style="height:42px;border:1px solid var(--line);border-radius:8px"><?php foreach($students as $s):?><option value="<?=$s['id']?>"><?=htmlspecialchars($s['student_number'].' - '.$s['first_name'].' '.$s['last_name'])?></option><?php endforeach;?></select></label><label>Advance amount<input type="number" name="amount" min="1" step="0.01" required style="height:42px;border:1px solid var(--line);border-radius:8px;padding:0 10px"></label><button class="btn btn-primary" type="submit">Record advance</button></form></article><article class="panel table-panel-full"><div class="panel-header" style="padding:18px"><div><p>Credit ledger</p><h2>Available balances</h2></div></div><?php if($balances):?><div class="table-scroll" style="padding:0 18px 18px"><table><thead><tr><th>Student</th><th>Student ID</th><th>Available credit</th></tr></thead><tbody><?php foreach($balances as $b):?><tr><td><strong><?=htmlspecialchars($b['first_name'].' '.$b['last_name'])?></strong></td><td><?=htmlspecialchars($b['student_number'])?></td><td><strong>Rs. <?=number_format((float)$b['balance'],2)?></strong></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-sack-dollar"></i><strong>No advance balances</strong></div><?php endif;?></article></div></section></main><?php require __DIR__.'/../../includes/footer.php';?>
