<?php
$role = $portalRole ?? 'admin';
$navItems = [];
if ($role === 'teacher') {
    $navItems = [
        ['Dashboard','fa-house','/teacher/index.php','dashboard'],
        ['Attendance','fa-calendar-check','/admin/attendance/index.php','attendance'],
        ['Examinations','fa-square-poll-vertical','/admin/examinations/index.php','examinations'],
        ['Results','fa-award','/admin/examinations/results.php','results'],
        ['Digital Diary','fa-book-open','/admin/diary/index.php','diary'],
        ['Messages','fa-comments','/admin/communication/messages.php','messages'],
    ];
} elseif ($role === 'accountant') {
    $navItems = [
        ['Dashboard','fa-house','/accountant/index.php','dashboard'],
        ['Fee Collection','fa-coins','/admin/fees/index.php','fees'],
        ['Challans & Receipts','fa-receipt','/admin/fees/documents.php','documents'],
        ['Advance Balances','fa-sack-dollar','/admin/fees/advance.php','advance'],
        ['Expenses','fa-wallet','/admin/finance/expenses.php','expenses'],
        ['Financial Ledger','fa-book','/admin/finance/ledger.php','ledger'],
    ];
} elseif ($role === 'parent') {
    $navItems = [
        ['Dashboard','fa-house','/parent/index.php','dashboard'],
        ['My Children','fa-user-graduate','/parent/children.php','children'],
        ['Fee Records','fa-coins','/parent/fees.php','fees'],
        ['Announcements','fa-bullhorn','/parent/announcements.php','announcements'],
        ['Messages','fa-comments','/admin/communication/messages.php','messages'],
    ];
} elseif ($role === 'student') {
    $navItems = [
        ['Dashboard','fa-house','/student/index.php','dashboard'],
        ['My Attendance','fa-calendar-check','/student/attendance.php','attendance'],
        ['My Results','fa-award','/student/results.php','results'],
        ['Digital Diary','fa-book-open','/student/diary.php','diary'],
        ['Announcements','fa-bullhorn','/student/announcements.php','announcements'],
    ];
}
$active = $activePage ?? 'dashboard';
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= BASE_URL ?>/<?= $role === 'teacher' ? 'teacher' : ($role === 'accountant' ? 'accountant' : $role) ?>/index.php" aria-label="<?= ucfirst($role) ?> portal">
        <div class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></div>
        <div><strong>CAMPUSOS</strong><small><?= ucfirst($role) ?> Portal</small></div>
    </a>
    <nav class="sidebar-nav" aria-label="<?= ucfirst($role) ?> navigation">
        <div class="nav-section">
            <span><?= ucfirst($role) ?> workspace</span>
            <?php foreach ($navItems as $item): ?>
                <a class="<?= $active === $item[3] ? 'active' : '' ?>" href="<?= BASE_URL ?><?= $item[2] ?>">
                    <i class="fa-solid <?= $item[1] ?>"></i><span><?= htmlspecialchars($item[0]) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="nav-section">
            <span>Account</span>
            <a href="<?= BASE_URL ?>/logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Sign out</span></a>
        </div>
    </nav>
</aside>
