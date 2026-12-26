<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['super_admin','campus_admin']);
verifyCsrf();

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db = campusDb();
        $action = $_POST['action'] ?? '';
        if ($action === 'add') {
            $number = trim($_POST['student_number'] ?? '');
            $first = trim($_POST['first_name'] ?? '');
            $last = trim($_POST['last_name'] ?? '');
            if ($number === '' || $first === '' || $last === '') throw new RuntimeException('Student ID, first name and last name are required.');
            $stmt = $db->prepare('INSERT INTO students (student_number,first_name,last_name,gender,date_of_birth,phone,email,address,status) VALUES (:number,:first,:last,:gender,:dob,:phone,:email,:address,:status)');
            $stmt->execute([
                'number'=>$number,'first'=>$first,'last'=>$last,
                'gender'=>$_POST['gender'] ?: null,
                'dob'=>$_POST['date_of_birth'] ?: null,
                'phone'=>trim($_POST['phone'] ?? ''),'email'=>trim($_POST['email'] ?? ''),
                'address'=>trim($_POST['address'] ?? ''),'status'=>$_POST['status'] ?: 'active',
            ]);
            logActivity('Student created','Students',(string)$db->lastInsertId(),['student_number'=>$number]);
            $message = 'Student record created successfully.';
        } elseif ($action === 'archive') {
            $id = (int)$_POST['id'];
            $db->prepare("UPDATE students SET status='inactive' WHERE id=:id")->execute(['id'=>$id]);
            logActivity('Student archived','Students',(string)$id);
            $message = 'Student has been archived.';
        }
    } catch (Throwable $exception) {
        $error = $exception instanceof PDOException ? 'Unable to save the student record. The Student ID may already exist.' : $exception->getMessage();
    }
}

$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$sql = 'SELECT * FROM students WHERE 1=1';
$params = [];
if ($search !== '') {
    $sql .= ' AND (student_number LIKE :search OR first_name LIKE :search OR last_name LIKE :search OR phone LIKE :search)';
    $params['search'] = "%{$search}%";
}
if (in_array($status,['active','inactive','graduated','transferred'],true)) {
    $sql .= ' AND status=:status';
    $params['status'] = $status;
}
$sql .= ' ORDER BY created_at DESC LIMIT 200';
$stmt = campusDb()->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();
$pageTitle='Students';
$activePage='students';
require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/sidebar.php';
?>
<main class="workspace">
<header class="topbar"><button class="icon-btn menu-toggle" type="button"><i class="fa-solid fa-bars"></i></button><div class="page-heading"><p>Academic management</p><h1>Students</h1></div><div class="topbar-actions"><button class="btn btn-primary" id="openStudentForm" type="button" style="height:40px;padding:0 14px"><i class="fa-solid fa-plus"></i> Add student</button></div></header>
<section class="module-content">
<div class="module-toolbar">
<form class="filter-form" method="get"><div class="input-wrap" style="width:260px"><i class="fa-solid fa-magnifying-glass"></i><input name="q" value="<?=htmlspecialchars($search)?>" placeholder="Search students"></div><select name="status"><option value="">All statuses</option><?php foreach(['active','inactive','graduated','transferred'] as $s):?><option value="<?=$s?>" <?=$status==$s?'selected':''?>><?=ucfirst($s)?></option><?php endforeach;?></select><button class="btn" type="submit">Filter</button></form>
<strong><?=count($students)?> records</strong>
</div>
<?php if($message):?><div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><?=htmlspecialchars($message)?></div><?php endif;?>
<?php if($error):?><div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><?=htmlspecialchars($error)?></div><?php endif;?>
<div class="panel table-panel-full">
<?php if($students):?>
<div class="table-scroll"><table><thead><tr><th>Student</th><th>Student ID</th><th>Gender</th><th>Phone</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($students as $student):?><tr><td><strong><?=htmlspecialchars($student['first_name'].' '.$student['last_name'])?></strong><small><?=htmlspecialchars($student['email'] ?: 'No email')?></small></td><td><?=htmlspecialchars($student['student_number'])?></td><td><?=ucfirst(htmlspecialchars($student['gender'] ?: '-'))?></td><td><?=htmlspecialchars($student['phone'] ?: '-')?></td><td><span class="status-pill <?=htmlspecialchars($student['status'])?>"><?=ucfirst(htmlspecialchars($student['status']))?></span></td><td><?php if($student['status']!=='inactive'):?><form method="post" onsubmit="return confirm('Archive this student?')"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars(csrfToken())?>"><input type="hidden" name="action" value="archive"><input type="hidden" name="id" value="<?=$student['id']?>"><button class="text-btn danger" type="submit">Archive</button></form><?php endif;?></td></tr><?php endforeach;?>
</tbody></table></div>
<?php else:?><div class="empty-state"><i class="fa-solid fa-user-graduate"></i><strong>No students found</strong><span>Add a student or change the filters.</span></div><?php endif;?>
</div>
</section>
</main>
<dialog id="studentDialog" class="module-dialog"><form method="post" class="dialog-form"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars(csrfToken())?>"><input type="hidden" name="action" value="add"><div class="dialog-header"><div><p>Academic record</p><h2>Add student</h2></div><button type="button" class="icon-btn close-dialog"><i class="fa-solid fa-xmark"></i></button></div><div class="form-grid">
<label>Student ID *<input name="student_number" required></label><label>First name *<input name="first_name" required></label><label>Last name *<input name="last_name" required></label><label>Gender<select name="gender"><option value="">Select</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select></label><label>Date of birth<input type="date" name="date_of_birth"></label><label>Phone<input name="phone"></label><label>Email<input type="email" name="email"></label><label>Status<select name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></label><label class="span-2">Address<input name="address"></label>
</div><div class="dialog-actions"><button type="button" class="btn close-dialog">Cancel</button><button class="btn btn-primary" type="submit">Save student</button></div></form></dialog>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
