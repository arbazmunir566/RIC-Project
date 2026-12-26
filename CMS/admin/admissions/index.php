<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['super_admin','campus_admin']);
verifyCsrf();
$message=$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $db=campusDb(); $action=$_POST['action']??'';
  if($action==='add'){
   if(trim($_POST['applicant_name']??'')==='') throw new RuntimeException('Applicant name is required.');
   $stmt=$db->prepare('INSERT INTO admissions(applicant_name,phone,email,class_id,stage) VALUES(:name,:phone,:email,:class,:stage)');
   $stmt->execute(['name'=>trim($_POST['applicant_name']),'phone'=>trim($_POST['phone']??''),'email'=>trim($_POST['email']??''),'class'=>$_POST['class_id']?:null,'stage'=>$_POST['stage']?:'enquiry']);
   logActivity('Admission enquiry created','Admissions',(string)$db->lastInsertId());
   $message='Admission record created.';
  }elseif($action==='stage'){
   $stmt=$db->prepare('UPDATE admissions SET stage=:stage WHERE id=:id');
   $stmt->execute(['stage'=>$_POST['stage'],'id'=>(int)$_POST['id']]);
   logActivity('Admission stage updated','Admissions',(string)$_POST['id'],['stage'=>$_POST['stage']]);
   $message='Application stage updated.';
  }
 }catch(Throwable $e){$error=$e->getMessage();}
}
$classes=campusDb()->query('SELECT id,name FROM classes ORDER BY name')->fetchAll();
$rows=campusDb()->query('SELECT a.*,c.name class_name FROM admissions a LEFT JOIN classes c ON c.id=a.class_id ORDER BY a.created_at DESC LIMIT 200')->fetchAll();
$pageTitle='Admissions';require __DIR__.'/../../includes/header.php';require __DIR__.'/../../includes/sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Academic management</p><h1>Admissions</h1></div><div class="topbar-actions"><button class="btn btn-primary" id="openAdmissionForm" style="height:40px;padding:0 14px"><i class="fa-solid fa-plus"></i> New enquiry</button></div></header>
<section class="module-content"><?php if($message):?><div class="alert alert-success"><?=$message?></div><?php endif;if($error):?><div class="alert alert-error"><?=$error?></div><?php endif;?>
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:14px"><?php foreach(['enquiry','application','under_review','approved'] as $stage):?><article class="stat-card" style="min-height:85px"><div><p><?=ucwords(str_replace('_',' ',$stage))?></p><strong><?=count(array_filter($rows,fn($r)=>$r['stage']===$stage))?></strong></div></article><?php endforeach;?></div>
<div class="panel table-panel-full"><?php if($rows):?><div class="table-scroll"><table><thead><tr><th>Applicant</th><th>Contact</th><th>Class</th><th>Stage</th><th>Submitted</th><th>Update</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><strong><?=htmlspecialchars($r['applicant_name'])?></strong></td><td><?=htmlspecialchars($r['phone']?:'-')?><small><?=htmlspecialchars($r['email']?:'')?></small></td><td><?=htmlspecialchars($r['class_name']?:'-')?></td><td><span class="status-pill <?=htmlspecialchars($r['stage'])?>"><?=ucwords(str_replace('_',' ',htmlspecialchars($r['stage'])))?></span></td><td><?=date('d M Y',strtotime($r['created_at']))?></td><td><form method="post" style="display:flex;gap:5px"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars(csrfToken())?>"><input type="hidden" name="action" value="stage"><input type="hidden" name="id" value="<?=$r['id']?>"><select name="stage" style="height:34px;border:1px solid var(--line);border-radius:7px"><?php foreach(['enquiry','application','under_review','approved','rejected','enrolled'] as $stage):?><option <?=$r['stage']===$stage?'selected':''?>><?=$stage?></option><?php endforeach;?></select><button class="text-btn" type="submit">Save</button></form></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-file-circle-plus"></i><strong>No admission records</strong><span>Create the first enquiry.</span></div><?php endif;?></div>
</section></main>
<dialog id="admissionDialog" class="module-dialog"><form method="post" class="dialog-form"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="action" value="add"><div class="dialog-header"><div><p>Admission pipeline</p><h2>New enquiry</h2></div><button type="button" class="icon-btn" onclick="admissionDialog.close()">×</button></div><div class="form-grid"><label class="span-2">Applicant name *<input name="applicant_name" required></label><label>Phone<input name="phone"></label><label>Email<input type="email" name="email"></label><label>Class<select name="class_id"><option value="">Select</option><?php foreach($classes as $c):?><option value="<?=$c['id']?>"><?=htmlspecialchars($c['name'])?></option><?php endforeach;?></select></label><label>Stage<select name="stage"><option value="enquiry">Enquiry</option><option value="application">Application</option><option value="under_review">Under Review</option></select></label></div><div class="dialog-actions"><button type="button" class="btn" onclick="admissionDialog.close()">Cancel</button><button class="btn btn-primary" type="submit">Save enquiry</button></div></form></dialog>
<script>const admissionDialog=document.getElementById('admissionDialog');document.getElementById('openAdmissionForm').onclick=()=>admissionDialog.showModal()</script>
<?php require __DIR__.'/../../includes/footer.php';?>
