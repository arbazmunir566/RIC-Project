<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
requireRole(['super_admin','campus_admin','accountant']);
verifyCsrf();
$answer='';$question=trim($_GET['q']??$_POST['question']??'');
if($question!==''){
 $db=campusDb();$q=strtolower($question);
 if(str_contains($q,'student')&&(str_contains($q,'enroll')||str_contains($q,'active'))){
  $answer='Currently active students: <strong>'.number_format((int)$db->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn()).'</strong>.';
 }elseif(str_contains($q,'fee')&&str_contains($q,'outstanding')){
  $answer='Current outstanding fee balance: <strong>Rs. '.number_format((float)$db->query("SELECT COALESCE(SUM(amount_due-amount_paid),0) FROM student_fees WHERE status IN ('pending','partially_paid','overdue')")->fetchColumn(),2).'</strong>.';
 }elseif(str_contains($q,'fee')&&str_contains($q,'collected')){
  $answer='Fees collected this month: <strong>Rs. '.number_format((float)$db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE YEAR(paid_at)=YEAR(CURDATE()) AND MONTH(paid_at)=MONTH(CURDATE())")->fetchColumn(),2).'</strong>.';
 }elseif(str_contains($q,'attendance')&&str_contains($q,'today')){
  $answer='Today’s attendance records: <strong>'.number_format((int)$db->query("SELECT COUNT(*) FROM student_attendance WHERE attendance_date=CURDATE()")->fetchColumn()).'</strong>, with present records: <strong>'.number_format((int)$db->query("SELECT COUNT(*) FROM student_attendance WHERE attendance_date=CURDATE() AND status='present'")->fetchColumn()).'</strong>.';
 }elseif(str_contains($q,'expense')){
  $answer='Expenses recorded this month: <strong>Rs. '.number_format((float)$db->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE YEAR(expense_date)=YEAR(CURDATE()) AND MONTH(expense_date)=MONTH(CURDATE())")->fetchColumn(),2).'</strong>.';
 }elseif(str_contains($q,'announcement')){
  $answer='Suggested announcement: “Dear parents and students, please check the latest notices and academic updates through CAMPUSOS. Thank you for staying connected.”';
 }else{$answer='I can answer database-backed questions about active students, outstanding fees, monthly fee collection, today’s attendance and monthly expenses. External AI is not required.';}
}
$pageTitle='AI Assistant';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Administrative assistant</p><h1>AI Assistant</h1></div></header><section class="module-content"><div class="panel" style="max-width:760px;margin:auto;padding:22px"><div class="panel-header"><div><p>Database-backed assistant</p><h2>Ask CAMPUSOS</h2></div><span class="status-pill">No API required</span></div><div style="min-height:250px;padding:20px 0"><?php if($answer):?><article style="padding:14px;border-radius:10px;background:#edf1ff;border:1px solid #dde5fb;margin-bottom:12px"><strong>You asked:</strong> <?=htmlspecialchars($question)?></article><article style="padding:14px;border-radius:10px;background:#f8f9fc;border:1px solid var(--line)"><?=$answer?></article><?php else:?><div class="empty-state" style="height:220px"><i class="fa-solid fa-wand-magic-sparkles"></i><strong>What can I help you summarize?</strong><span>Try a suggested question below.</span></div><?php endif;?></div><form method="post" style="display:flex;gap:8px"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input name="question" value="<?=htmlspecialchars($question)?>" required style="flex:1;height:46px;border:1px solid var(--line);border-radius:9px;padding:0 12px" placeholder="Ask about students, fees or attendance"><button class="btn btn-primary" type="submit" style="height:46px;padding:0 16px">Ask</button></form><div style="display:flex;flex-wrap:wrap;gap:7px;margin-top:12px"><?php foreach(['How many students are active?','How much fee is outstanding?','How much fee was collected this month?',"Show today's attendance summary",'Summarize monthly expenses','Draft an announcement'] as $q):?><a class="status-pill" href="?q=<?=urlencode($q)?>"><?=htmlspecialchars($q)?></a><?php endforeach;?></div></div></section></main><?php require __DIR__.'/../includes/footer.php';?>
