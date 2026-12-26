<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin','campus_admin']);
verifyCsrf();$message=$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{$db=campusDb();
 if(($_POST['action']??'')==='create'){
  $name=trim($_POST['name']??'');$start=$_POST['start_date']??'';$end=$_POST['end_date']??'';
  if($name===''||$start===''||$end===''||$end<$start)throw new RuntimeException('Enter a valid name and date range.');
  $db->beginTransaction();
  if(isset($_POST['is_current']))$db->exec('UPDATE academic_years SET is_current=0');
  $stmt=$db->prepare('INSERT INTO academic_years(name,start_date,end_date,is_current) VALUES(:name,:start,:end,:current)');
  $stmt->execute(['name'=>$name,'start'=>$start,'end'=>$end,'current'=>isset($_POST['is_current'])?1:0]);
  $db->commit();logActivity('Academic year created','System',(string)$db->lastInsertId());$message='Academic year created.';
 }elseif(($_POST['action']??'')==='current'){
  $db->beginTransaction();$db->exec('UPDATE academic_years SET is_current=0');
  $db->prepare('UPDATE academic_years SET is_current=1 WHERE id=:id')->execute(['id'=>(int)$_POST['year_id']]);
  $db->commit();logActivity('Current academic year changed','System',(string)$_POST['year_id']);$message='Current academic year updated.';
 }
 }catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();$error=$e instanceof PDOException?'The academic year name may already exist.':$e->getMessage();}
}
$years=campusDb()->query('SELECT * FROM academic_years ORDER BY start_date DESC')->fetchAll();
$pageTitle='Academic Years';require __DIR__.'/../../includes/header.php';require __DIR__.'/../../includes/sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>System administration</p><h1>Academic Years</h1></div></header><section class="module-content"><?php if($message):?><div class="alert alert-success"><?=$message?></div><?php endif;if($error):?><div class="alert alert-error"><?=htmlspecialchars($error)?></div><?php endif;?>
<div class="analytics-grid" style="grid-template-columns:360px 1fr"><article class="panel" style="padding:18px"><div class="panel-header"><div><p>Academic period</p><h2>Create academic year</h2></div></div><form method="post" style="display:flex;flex-direction:column;gap:10px;margin-top:14px"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="action" value="create"><label>Name<input name="name" placeholder="2027-2028" required style="width:100%;height:42px;border:1px solid var(--line);border-radius:8px;padding:0 10px"></label><label>Start date<input type="date" name="start_date" required style="width:100%;height:42px;border:1px solid var(--line);border-radius:8px;padding:0 10px"></label><label>End date<input type="date" name="end_date" required style="width:100%;height:42px;border:1px solid var(--line);border-radius:8px;padding:0 10px"></label><label style="display:flex;gap:8px;align-items:center;font-size:11px"><input type="checkbox" name="is_current" checked> Set as current academic year</label><button class="btn btn-primary" type="submit">Create year</button></form></article><article class="panel table-panel-full"><div class="panel-header" style="padding:18px"><div><p>Configured periods</p><h2>Academic calendar</h2></div></div><?php if($years):?><div class="table-scroll" style="padding:0 18px 18px"><table><thead><tr><th>Name</th><th>Period</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($years as $y):?><tr><td><strong><?=htmlspecialchars($y['name'])?></strong></td><td><?=date('d M Y',strtotime($y['start_date']))?> - <?=date('d M Y',strtotime($y['end_date']))?></td><td><span class="status-pill <?=$y['is_current']?'approved':'pending'?>"><?=$y['is_current']?'Current':'Inactive'?></span></td><td><?php if(!$y['is_current']):?><form method="post"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="action" value="current"><input type="hidden" name="year_id" value="<?=$y['id']?>"><button class="text-btn" type="submit">Set current</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-calendar-days"></i><strong>No academic years</strong></div><?php endif;?></article></div></section></main><?php require __DIR__.'/../../includes/footer.php';?>
