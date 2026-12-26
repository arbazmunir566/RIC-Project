<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin','campus_admin','accountant']);
verifyCsrf();
$message=$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $db=campusDb();$action=$_POST['action']??'';
  if($action==='generate'){
   $month=$_POST['fee_month']??date('Y-m');if(!preg_match('/^\d{4}-\d{2}$/',$month))throw new RuntimeException('Fee month must be in YYYY-MM format.');$due=$_POST['due_date']??($month.'-10');
   $studentIds=$_POST['student_ids']??[];$amount=(float)$_POST['amount_due'];
   if(!$studentIds||$amount<=0) throw new RuntimeException('Select at least one student and enter a valid amount.');
   $db->beginTransaction();
   $stmt=$db->prepare('INSERT IGNORE INTO student_fees(student_id,fee_month,amount_due,due_date,status) VALUES(:sid,:month,:amount,:due,:status)');
   foreach($studentIds as $sid){
    $stmt->execute(['sid'=>(int)$sid,'month'=>$month,'amount'=>$amount,'due'=>$due,'status'=>'pending']);
   }
   $db->commit();logActivity('Monthly fees generated','Finance',$month,['month'=>$month,'students'=>count($studentIds),'amount'=>$amount]);$message='Fee challans/records generated successfully.';
  }elseif($action==='pay'){
   $studentId=(int)$_POST['student_id'];$feeId=(int)$_POST['student_fee_id'];$amount=(float)$_POST['amount'];$method=$_POST['payment_method']??'';if(!in_array($method,['cash','bank','card','mobile_wallet','other'],true))throw new RuntimeException('Select a valid payment method.');
   if($studentId<1||$feeId<1||$amount<=0) throw new RuntimeException('Invalid payment information.');
   $db->beginTransaction();
   $fee=$db->prepare('SELECT * FROM student_fees WHERE id=:id AND student_id=:sid FOR UPDATE');
   $fee->execute(['id'=>$feeId,'sid'=>$studentId]);$row=$fee->fetch();
   if(!$row) throw new RuntimeException('The fee record was not found.');
   $balance=(float)$row['amount_due']-(float)$row['amount_paid'];
   if($amount>$balance) throw new RuntimeException('Payment exceeds the outstanding balance.');
   $receipt='RCT-'.date('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(4)),0,8));
   $pay=$db->prepare('INSERT INTO payments(receipt_number,student_id,student_fee_id,amount,payment_method,transaction_reference,received_by) VALUES(:receipt,:sid,:fid,:amount,:method,:reference,:received)');
   $pay->execute(['receipt'=>$receipt,'sid'=>$studentId,'fid'=>$feeId,'amount'=>$amount,'method'=>$method,'reference'=>trim($_POST['transaction_reference']??''),'received'=>currentUser()['id']]);
   $paymentId=$db->lastInsertId();
   $db->prepare('INSERT INTO receipts(payment_id,receipt_number) VALUES(:pid,:receipt)')->execute(['pid'=>$paymentId,'receipt'=>$receipt]);
   $paid=(float)$row['amount_paid']+$amount;$status=$paid>=((float)$row['amount_due'])?'paid':($paid>0?'partially_paid':'pending');
   $db->prepare('UPDATE student_fees SET amount_paid=:paid,status=:status WHERE id=:id')->execute(['paid'=>$paid,'status'=>$status,'id'=>$feeId]);
   $db->commit();logActivity('Fee payment collected','Finance',$receipt,['amount'=>$amount,'student_id'=>$studentId]);$message='Payment collected. Receipt '.$receipt;
  }
 }catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();$error=$e->getMessage();}
}
$students=campusDb()->query('SELECT id,student_number,first_name,last_name FROM students WHERE status="active" ORDER BY first_name')->fetchAll();
$fees=campusDb()->query('SELECT sf.*,s.student_number,s.first_name,s.last_name FROM student_fees sf JOIN students s ON s.id=sf.student_id ORDER BY sf.due_date DESC LIMIT 200')->fetchAll();
$payments=campusDb()->query('SELECT p.*,s.first_name,s.last_name,s.student_number FROM payments p JOIN students s ON s.id=p.student_id ORDER BY p.paid_at DESC LIMIT 20')->fetchAll();
$pageTitle='Fee Management';require __DIR__.'/../../includes/header.php';require __DIR__.'/../../includes/sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Finance management</p><h1>Fee Management</h1></div><div class="topbar-actions"><button class="btn btn-primary" id="openFeePay" style="height:40px;padding:0 14px"><i class="fa-solid fa-money-bill-transfer"></i> Collect payment</button></div></header>
<section class="module-content"><?php if($message):?><div class="alert alert-success"><?=$message?></div><?php endif;if($error):?><div class="alert alert-error"><?=htmlspecialchars($error)?></div><?php endif;?>
<div class="analytics-grid" style="grid-template-columns:1fr 1fr"><article class="panel" style="padding:18px"><div class="panel-header"><div><p>Monthly billing</p><h2>Generate Fee Records</h2></div></div><form method="post" class="form-grid" style="margin-top:14px"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="action" value="generate"><label>Fee month<input type="month" name="fee_month" value="<?=date('Y-m')?>" required></label><label>Due date<input type="date" name="due_date" value="<?=date('Y-m').'-10'?>" required></label><label class="span-2">Amount per student<input type="number" name="amount_due" min="1" step="0.01" required></label><label class="span-2">Students<select name="student_ids[]" multiple size="6" required><?php foreach($students as $s):?><option value="<?=$s['id']?>"><?=htmlspecialchars($s['student_number'].' - '.$s['first_name'].' '.$s['last_name'])?></option><?php endforeach;?></select></label><div class="span-2"><button class="btn btn-primary" type="submit" style="height:42px;padding:0 16px">Generate records</button></div></form></article>
<article class="panel table-panel" style="height:360px"><div class="panel-header"><div><p>Receipts</p><h2>Recent payments</h2></div></div><?php if($payments):?><div class="table-scroll"><table><thead><tr><th>Receipt</th><th>Student</th><th>Amount</th></tr></thead><tbody><?php foreach($payments as $p):?><tr><td><?=htmlspecialchars($p['receipt_number'])?></td><td><?=htmlspecialchars($p['first_name'].' '.$p['last_name'])?></td><td><strong>Rs. <?=number_format((float)$p['amount'],0)?></strong></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-receipt"></i><strong>No payments recorded</strong></div><?php endif;?></article></div>
<div class="panel table-panel-full" style="margin-top:14px"><div class="panel-header"><div><p>Student balances</p><h2>Outstanding Fee Records</h2></div></div><?php if($fees):?><div class="table-scroll"><table><thead><tr><th>Student</th><th>Month</th><th>Due</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead><tbody><?php foreach($fees as $f):?><tr><td><strong><?=htmlspecialchars($f['first_name'].' '.$f['last_name'])?></strong><small><?=htmlspecialchars($f['student_number'])?></small></td><td><?=$f['fee_month']?></td><td>Rs. <?=number_format((float)$f['amount_due'],0)?></td><td>Rs. <?=number_format((float)$f['amount_paid'],0)?></td><td><strong>Rs. <?=number_format((float)$f['amount_due']-(float)$f['amount_paid'],0)?></strong></td><td><span class="status-pill <?=htmlspecialchars($f['status'])?>"><?=ucwords(str_replace('_',' ',htmlspecialchars($f['status'])))?></span></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-coins"></i><strong>No fee records</strong></div><?php endif;?></div>
</section></main>
<dialog id="feePayDialog" class="module-dialog"><form method="post" class="dialog-form"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="action" value="pay"><div class="dialog-header"><div><p>Fee collection</p><h2>Collect payment</h2></div><button type="button" class="icon-btn" onclick="feePayDialog.close()">×</button></div><div class="form-grid"><label class="span-2">Student<select name="student_id" id="paymentStudent" required><option value="">Select</option><?php foreach($students as $s):?><option value="<?=$s['id']?>"><?=htmlspecialchars($s['student_number'].' - '.$s['first_name'].' '.$s['last_name'])?></option><?php endforeach;?></select></label><label class="span-2">Outstanding fee<select name="student_fee_id" id="paymentFee" required><option value="">Select student first</option></select></label><label>Amount<input type="number" name="amount" min="1" step="0.01" required></label><label>Payment method<select name="payment_method"><option value="cash">Cash</option><option value="bank">Bank</option><option value="card">Card</option><option value="mobile_wallet">Mobile wallet</option></select></label><label class="span-2">Transaction reference<input name="transaction_reference"></label></div><div class="dialog-actions"><button type="button" class="btn" onclick="feePayDialog.close()">Cancel</button><button class="btn btn-primary" type="submit">Confirm payment</button></div></form></dialog>
<script>const feePayDialog=document.getElementById('feePayDialog');document.getElementById('openFeePay').onclick=()=>feePayDialog.showModal();document.getElementById('paymentStudent').onchange=async function(){const select=document.getElementById('paymentFee');select.innerHTML='<option>Loading...</option>';const r=await fetch('<?=BASE_URL?>/api/fee_records.php?student_id='+this.value);const d=await r.json();select.innerHTML=d.records?.length?d.records.map(f=>`<option value="${f.id}">${f.fee_month} - Balance Rs. ${f.balance}</option>`).join(''):'<option value="">No outstanding fees</option>'}</script>
<?php require __DIR__.'/../../includes/footer.php';?>
