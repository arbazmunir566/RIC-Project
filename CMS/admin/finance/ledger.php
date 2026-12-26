<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin','campus_admin','accountant']);
$db=campusDb();
$from=$_GET['from']??date('Y-m-01');$to=$_GET['to']??date('Y-m-d');
$income=$db->prepare("SELECT p.paid_at date_value,p.receipt_number reference,p.amount amount,'Fee income' category,p.payment_method description FROM payments p WHERE DATE(p.paid_at) BETWEEN :from AND :to");
$income->execute(['from'=>$from,'to'=>$to]);$incomeRows=$income->fetchAll();
$expenses=$db->prepare("SELECT e.expense_date date_value,CAST(e.id AS CHAR) reference,e.amount amount,e.category description,e.description category_name FROM expenses e WHERE e.expense_date BETWEEN :from AND :to");
$expenses->execute(['from'=>$from,'to'=>$to]);$expenseRows=$expenses->fetchAll();
$entries=[];
foreach($incomeRows as $r)$entries[]=['date'=>$r['date_value'],'reference'=>$r['reference'],'kind'=>'Income','category'=>'Fee income','description'=>ucwords(str_replace('_',' ', $r['description'])),'amount'=>(float)$r['amount']];
foreach($expenseRows as $r)$entries[]=['date'=>$r['date_value'],'reference'=>'EXP-'.$r['reference'],'kind'=>'Expense','category'=>$r['category'],'description'=>$r['category_name'],'amount'=>(float)$r['amount']];
usort($entries,fn($a,$b)=>strcmp($b['date'],$a['date']));
$incomeTotal=array_sum(array_map(fn($r)=>$r['kind']==='Income'?$r['amount']:0,$entries));
$expenseTotal=array_sum(array_map(fn($r)=>$r['kind']==='Expense'?$r['amount']:0,$entries));
$pageTitle='Financial Ledger';require __DIR__.'/../../includes/header.php';require __DIR__.'/../../includes/sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Finance management</p><h1>Financial Ledger</h1></div></header><section class="module-content"><form method="get" class="filter-form panel" style="padding:12px;margin-bottom:14px"><label style="font-size:10px;font-weight:700">From<input type="date" name="from" value="<?=htmlspecialchars($from)?>" style="margin-left:7px;height:38px"></label><label style="font-size:10px;font-weight:700">To<input type="date" name="to" value="<?=htmlspecialchars($to)?>" style="margin-left:7px;height:38px"></label><button class="btn" type="submit" style="height:38px;border:1px solid var(--line)">Apply</button></form>
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:14px"><article class="stat-card" style="min-height:90px"><div><p>Income</p><strong>Rs. <?=number_format($incomeTotal,2)?></strong></div></article><article class="stat-card" style="min-height:90px"><div><p>Expenses</p><strong>Rs. <?=number_format($expenseTotal,2)?></strong></div></article><article class="stat-card" style="min-height:90px"><div><p>Net Surplus / Deficit</p><strong>Rs. <?=number_format($incomeTotal-$expenseTotal,2)?></strong></div></article></div>
<div class="panel table-panel-full"><div class="panel-header" style="padding:18px"><div><p>Accounting entries</p><h2>Date-range transaction ledger</h2></div></div><?php if($entries):?><div class="table-scroll" style="padding:0 18px 18px"><table><thead><tr><th>Date</th><th>Reference</th><th>Type</th><th>Category</th><th>Description</th><th>Amount</th></tr></thead><tbody><?php foreach($entries as $e):?><tr><td><?=date('d M Y',strtotime($e['date']))?></td><td><?=htmlspecialchars($e['reference'])?></td><td><span class="status-pill <?=$e['kind']=='Income'?'paid':'inactive'?>"><?=$e['kind']?></span></td><td><?=htmlspecialchars($e['category'])?></td><td><?=htmlspecialchars($e['description'])?></td><td><strong><?=$e['kind']=='Expense'?'-':'+'?> Rs. <?=number_format($e['amount'],2)?></strong></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-book"></i><strong>No transactions in this period</strong></div><?php endif;?></div></section></main><?php require __DIR__.'/../../includes/footer.php';?>
