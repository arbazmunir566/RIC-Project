<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin','campus_admin','teacher']);
verifyCsrf();$message=$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{$name=trim($_POST['name']??'');$code=strtoupper(trim($_POST['code']??''));
 if($name==='')throw new RuntimeException('Subject name is required.');
 $stmt=campusDb()->prepare('INSERT INTO subjects(name,code) VALUES(:name,:code)');
 $stmt->execute(['name'=>$name,'code'=>$code?:null]);logActivity('Subject created','Academics',(string)campusDb()->lastInsertId());$message='Subject created successfully.';
 }catch(Throwable $e){$error=$e instanceof PDOException?'The subject or subject code already exists.':$e->getMessage();}
}
$rows=campusDb()->query('SELECT * FROM subjects ORDER BY name')->fetchAll();
$pageTitle='Subjects';require __DIR__.'/../../includes/header.php';require __DIR__.'/../../includes/sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Academic structure</p><h1>Subjects</h1></div></header><section class="module-content"><?php if($message):?><div class="alert alert-success"><?=$message?></div><?php endif;if($error):?><div class="alert alert-error"><?=htmlspecialchars($error)?></div><?php endif;?>
<div class="analytics-grid" style="grid-template-columns:340px 1fr"><article class="panel" style="padding:18px"><div class="panel-header"><div><p>New subject</p><h2>Add subject</h2></div></div><form method="post" style="display:flex;flex-direction:column;gap:10px;margin-top:14px"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><label>Subject name *<input name="name" required style="width:100%;height:42px;border:1px solid var(--line);border-radius:8px;padding:0 10px"></label><label>Subject code<input name="code" maxlength="30" style="width:100%;height:42px;border:1px solid var(--line);border-radius:8px;padding:0 10px"></label><button class="btn btn-primary" type="submit">Save subject</button></form></article><article class="panel table-panel-full"><div class="panel-header" style="padding:18px"><div><p>Curriculum</p><h2>Subject directory</h2></div></div><?php if($rows):?><div class="table-scroll" style="padding:0 18px 18px"><table><thead><tr><th>Subject</th><th>Code</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><strong><?=htmlspecialchars($r['name'])?></strong></td><td><span class="status-pill"><?=htmlspecialchars($r['code']?:'-')?></span></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="empty-state"><i class="fa-solid fa-book-open-reader"></i><strong>No subjects</strong></div><?php endif;?></article></div></section></main><?php require __DIR__.'/../../includes/footer.php';?>
