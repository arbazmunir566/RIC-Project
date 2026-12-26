<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/auth.php';
requireRole(['super_admin','campus_admin']);
verifyCsrf();$message=$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{$slug=trim($_POST['slug']??'');$title=trim($_POST['title']??'');$content=trim($_POST['content']??'');
 if(!preg_match('/^[a-z0-9-]+$/',$slug)||$title===''||$content==='')throw new RuntimeException('Use a valid lowercase slug and complete all content fields.');
 $stmt=campusDb()->prepare('INSERT INTO website_pages(slug,title,content,is_published) VALUES(:slug,:title,:content,1) ON DUPLICATE KEY UPDATE title=VALUES(title),content=VALUES(content),is_published=1');
 $stmt->execute(['slug'=>$slug,'title'=>$title,'content'=>$content]);logActivity('Public website page saved','Website',$slug);$message='Public website page saved.';
 }catch(Throwable $e){$error=$e->getMessage();}
}
$pages=campusDb()->query('SELECT * FROM website_pages ORDER BY title')->fetchAll();
$selectedSlug=$_GET['slug']??'';$selected=null;if($selectedSlug){$stmt=campusDb()->prepare('SELECT * FROM website_pages WHERE slug=:slug');$stmt->execute(['slug'=>$selectedSlug]);$selected=$stmt->fetch();}
$pageTitle='Website CMS';require __DIR__.'/../../includes/header.php';require __DIR__.'/../../includes/sidebar.php';
?>
<main class="workspace"><header class="topbar"><button class="icon-btn menu-toggle"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Public website</p><h1>Website Content</h1></div></header><section class="module-content"><?php if($message):?><div class="alert alert-success"><?=$message?></div><?php endif;if($error):?><div class="alert alert-error"><?=htmlspecialchars($error)?></div><?php endif;?>
<div class="analytics-grid" style="grid-template-columns:360px 1fr"><article class="panel" style="padding:18px"><div class="panel-header"><div><p>CMS pages</p><h2>Available pages</h2></div></div><div style="margin-top:12px"><?php foreach($pages as $p):?><a href="?slug=<?=urlencode($p['slug'])?>" style="display:block;padding:10px;border-bottom:1px solid var(--line);font-size:11px"><strong><?=htmlspecialchars($p['title'])?></strong><small style="display:block;margin-top:3px;color:var(--muted)"><?=htmlspecialchars($p['slug'])?></small></a><?php endforeach;if(!$pages):?><div class="empty-state"><i class="fa-solid fa-globe"></i><strong>No custom pages</strong></div><?php endif;?></div></article><article class="panel" style="padding:18px"><div class="panel-header"><div><p>Page editor</p><h2><?= $selected?'Edit page':'Create page'?></h2></div></div><form method="post" style="display:flex;flex-direction:column;gap:10px;margin-top:14px"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><label>Page slug<input name="slug" value="<?=htmlspecialchars($selected['slug']??'')?>" pattern="[a-z0-9-]+" required style="width:100%;height:42px;border:1px solid var(--line);border-radius:8px;padding:0 10px"></label><label>Title<input name="title" value="<?=htmlspecialchars($selected['title']??'')?>" required style="width:100%;height:42px;border:1px solid var(--line);border-radius:8px;padding:0 10px"></label><label>Content<textarea name="content" required rows="12" style="width:100%;border:1px solid var(--line);border-radius:8px;padding:10px"><?=htmlspecialchars($selected['content']??'')?></textarea></label><button class="btn btn-primary" type="submit" style="height:42px">Save public page</button></form></article></div></section></main><?php require __DIR__.'/../../includes/footer.php';?>
