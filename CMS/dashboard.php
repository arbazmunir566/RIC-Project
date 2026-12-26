<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
requireRole(['super_admin', 'campus_admin', 'accountant', 'teacher', 'parent', 'student']);

if (hasRole('parent') && !hasRole('super_admin') && !hasRole('campus_admin')) {
    header('Location: ' . BASE_URL . '/parent/index.php');
    exit;
}
if (hasRole('student') && !hasRole('super_admin') && !hasRole('campus_admin')) {
    header('Location: ' . BASE_URL . '/student/index.php');
    exit;
}
if (hasRole('teacher') && !hasRole('super_admin') && !hasRole('campus_admin')) {
    header('Location: ' . BASE_URL . '/teacher/index.php');
    exit;
}
if (hasRole('accountant') && !hasRole('super_admin') && !hasRole('campus_admin')) {
    header('Location: ' . BASE_URL . '/accountant/index.php');
    exit;
}

$stats = [
    'students' => 0,
    'teachers' => 0,
    'staff' => 0,
    'attendance' => 0,
    'fee_today' => 0,
    'outstanding' => 0,
    'expenses' => 0,
    'admissions' => 0,
];
$dbReady = true;
$recentPayments = [];
$admissions = [];
$feeMonthlyLabels = [];
$feeMonthlyValues = [];

try {
    $db = campusDb();
    $queries = [
        'students' => "SELECT COUNT(*) FROM students WHERE status='active'",
        'teachers' => "SELECT COUNT(*) FROM teachers WHERE employment_status='active'",
        'staff' => "SELECT COUNT(*) FROM users WHERE status='active'",
        'attendance' => "SELECT ROUND(100 * SUM(status='present') / NULLIF(COUNT(*),0),1) FROM student_attendance WHERE attendance_date=CURDATE()",
        'fee_today' => "SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE(paid_at)=CURDATE()",
        'outstanding' => "SELECT COALESCE(SUM(amount_due-amount_paid),0) FROM student_fees WHERE status IN ('pending','partially_paid','overdue')",
        'expenses' => "SELECT COALESCE(SUM(amount),0) FROM expenses WHERE YEAR(expense_date)=YEAR(CURDATE()) AND MONTH(expense_date)=MONTH(CURDATE())",
        'admissions' => "SELECT COUNT(*) FROM admissions WHERE stage IN ('enquiry','application','under_review')",
    ];
    foreach ($queries as $key => $sql) {
        $stats[$key] = (float)$db->query($sql)->fetchColumn();
    }
    $recentPayments = $db->query(
        "SELECT p.receipt_number,p.amount,p.payment_method,p.paid_at,s.first_name,s.last_name,s.student_number
         FROM payments p JOIN students s ON s.id=p.student_id
         ORDER BY p.paid_at DESC LIMIT 5"
    )->fetchAll();
    $admissions = $db->query(
        "SELECT applicant_name,stage,created_at FROM admissions ORDER BY created_at DESC LIMIT 5"
    )->fetchAll();
    $feeMonthlyRows = $db->query(
        "SELECT DATE_FORMAT(paid_at,'%b') AS month_name, COALESCE(SUM(amount),0) AS amount
         FROM payments
         WHERE paid_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH)
         GROUP BY DATE_FORMAT(paid_at,'%Y-%m'),DATE_FORMAT(paid_at,'%b')
         ORDER BY DATE_FORMAT(paid_at,'%Y-%m')"
    )->fetchAll();
    foreach ($feeMonthlyRows as $feeRow) {
        $feeMonthlyLabels[] = $feeRow['month_name'];
        $feeMonthlyValues[] = (float)$feeRow['amount'];
    }
} catch (PDOException $exception) {
    $dbReady = false;
}

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>
<main class="workspace">
    <header class="topbar">
        <button class="icon-btn menu-toggle" type="button" aria-label="Toggle sidebar" aria-controls="sidebar"><i class="fa-solid fa-bars"></i></button>
        <div class="page-heading">
            <p>Overview</p>
            <h1>Good <?= date('H') < 12 ? 'morning' : (date('H') < 17 ? 'afternoon' : 'evening') ?>, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?></h1>
        </div>
        <div class="topbar-actions">
            <label class="global-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" placeholder="Search students, fees..." aria-label="Global search"></label>
            <button class="icon-btn notification-btn" type="button" aria-label="Notifications"><i class="fa-regular fa-bell"></i><span></span></button>
            <div class="profile">
                <div class="avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                <div><strong><?= htmlspecialchars($user['name']) ?></strong><small><?= htmlspecialchars(str_replace('_',' ',ucfirst($user['roles'][0] ?? 'Admin'))) ?></small></div>
                <a class="profile-link" href="<?= BASE_URL ?>/logout.php" title="Sign out"><i class="fa-solid fa-chevron-down"></i></a>
            </div>
        </div>
    </header>

    <?php if (!$dbReady): ?>
        <div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation"></i>
            Database is not ready. Import <strong>database/campusos.sql</strong> in phpMyAdmin, then reload this page.
        </div>
    <?php endif; ?>

    <section class="dashboard-content">
        <div class="academic-year"><span>Academic year</span><strong>2026 - 2027</strong></div>
        <div class="stats-grid">
            <article class="stat-card"><div class="stat-icon blue"><i class="fa-solid fa-user-graduate"></i></div><div><p>Total Students</p><strong><?= number_format($stats['students']) ?></strong><span class="stat-trend positive"><i class="fa-solid fa-arrow-trend-up"></i> Active</span></div></article>
            <article class="stat-card"><div class="stat-icon violet"><i class="fa-solid fa-chalkboard-user"></i></div><div><p>Active Teachers</p><strong><?= number_format($stats['teachers']) ?></strong><span class="stat-trend">Teaching staff</span></div></article>
            <article class="stat-card"><div class="stat-icon teal"><i class="fa-solid fa-users"></i></div><div><p>Total Staff</p><strong><?= number_format($stats['staff']) ?></strong><span class="stat-trend">System users</span></div></article>
            <article class="stat-card"><div class="stat-icon orange"><i class="fa-solid fa-calendar-check"></i></div><div><p>Today's Attendance</p><strong><?= $stats['attendance'] ? number_format($stats['attendance'],1).'%' : '0%' ?></strong><span class="stat-trend">Daily average</span></div></article>
            <article class="stat-card"><div class="stat-icon green"><i class="fa-solid fa-money-bill-trend-up"></i></div><div><p>Fee Collected Today</p><strong>Rs. <?= number_format($stats['fee_today'],0) ?></strong><span class="stat-trend positive">Live collection</span></div></article>
            <article class="stat-card"><div class="stat-icon red"><i class="fa-solid fa-file-invoice-dollar"></i></div><div><p>Outstanding Fees</p><strong>Rs. <?= number_format($stats['outstanding'],0) ?></strong><span class="stat-trend">Current balance</span></div></article>
            <article class="stat-card"><div class="stat-icon pink"><i class="fa-solid fa-wallet"></i></div><div><p>Monthly Expenses</p><strong>Rs. <?= number_format($stats['expenses'],0) ?></strong><span class="stat-trend">This month</span></div></article>
            <article class="stat-card"><div class="stat-icon cyan"><i class="fa-solid fa-file-circle-plus"></i></div><div><p>Pending Admissions</p><strong><?= number_format($stats['admissions']) ?></strong><span class="stat-trend">In pipeline</span></div></article>
        </div>

        <div class="analytics-grid">
            <article class="panel chart-panel wide"><div class="panel-header"><div><p>Financial overview</p><h2>Fee Collection</h2></div><button class="panel-filter">Recent 12 months <i class="fa-solid fa-chevron-down"></i></button></div><div class="chart-wrap"><canvas id="feeChart" data-labels="<?= htmlspecialchars(json_encode($feeMonthlyLabels)) ?>" data-values="<?= htmlspecialchars(json_encode($feeMonthlyValues)) ?>"></canvas></div></article>
            <article class="panel chart-panel"><div class="panel-header"><div><p>Today's record</p><h2>Attendance</h2></div></div><div class="donut-wrap"><canvas id="attendanceChart"></canvas><div class="donut-center"><strong><?= number_format($stats['attendance'],1) ?>%</strong><span>Present</span></div></div></article>
            <article class="panel table-panel"><div class="panel-header"><div><p>Latest activity</p><h2>Recent Fee Transactions</h2></div><a href="<?= BASE_URL ?>/admin/fees/index.php">View all</a></div>
                <?php if ($recentPayments): ?>
                    <div class="table-scroll"><table><thead><tr><th>Student</th><th>Receipt</th><th>Method</th><th>Amount</th></tr></thead><tbody>
                    <?php foreach ($recentPayments as $payment): ?><tr><td><strong><?= htmlspecialchars($payment['first_name'].' '.$payment['last_name']) ?></strong><small><?= htmlspecialchars($payment['student_number']) ?></small></td><td><?= htmlspecialchars($payment['receipt_number']) ?></td><td><?= htmlspecialchars(str_replace('_',' ',ucfirst($payment['payment_method']))) ?></td><td><strong>Rs. <?= number_format((float)$payment['amount'],0) ?></strong></td></tr><?php endforeach; ?>
                    </tbody></table></div>
                <?php else: ?><div class="empty-state"><i class="fa-solid fa-receipt"></i><strong>No fee transactions yet</strong><span>Collected payments will appear here.</span></div><?php endif; ?>
            </article>
            <article class="panel table-panel"><div class="panel-header"><div><p>Admission pipeline</p><h2>Latest Applications</h2></div><a href="<?= BASE_URL ?>/admin/admissions/index.php">View all</a></div>
                <?php if ($admissions): ?>
                    <div class="table-scroll"><table><thead><tr><th>Applicant</th><th>Stage</th><th>Date</th></tr></thead><tbody>
                    <?php foreach ($admissions as $admission): ?><tr><td><strong><?= htmlspecialchars($admission['applicant_name']) ?></strong></td><td><span class="status-pill"><?= htmlspecialchars(str_replace('_',' ',ucfirst($admission['stage']))) ?></span></td><td><?= date('d M Y', strtotime($admission['created_at'])) ?></td></tr><?php endforeach; ?>
                    </tbody></table></div>
                <?php else: ?><div class="empty-state"><i class="fa-solid fa-file-circle-plus"></i><strong>No admission applications</strong><span>New applications will appear here.</span></div><?php endif; ?>
            </article>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
