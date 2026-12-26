<?php
$active = $activePage ?? '';
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= BASE_URL ?>/dashboard.php" aria-label="CAMPUSOS dashboard">
        <div class="brand-mark"><i class="fa-solid fa-graduation-cap"></i></div>
        <div>
            <strong>CAMPUSOS</strong>
            <small><?= htmlspecialchars(CAMPUS_NAME) ?></small>
        </div>
    </a>
    <nav class="sidebar-nav" aria-label="Primary navigation">
        <div class="nav-section">
            <span>Overview</span>
            <a class="<?= $active === 'dashboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>/dashboard.php">
                <i class="fa-solid fa-grid-2"></i><span>Dashboard</span>
            </a>
        </div>
        <div class="nav-section">
            <span>Academic</span>
            <a class="<?= $active === 'students' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/students/index.php"><i class="fa-solid fa-user-graduate"></i><span>Students</span></a>
            <a href="<?= BASE_URL ?>/admin/admissions/index.php"><i class="fa-solid fa-file-circle-plus"></i><span>Admissions</span></a>
            <a href="<?= BASE_URL ?>/admin/teachers/index.php"><i class="fa-solid fa-chalkboard-user"></i><span>Teachers</span></a>
            <a href="<?= BASE_URL ?>/admin/teachers/assignments.php"><i class="fa-solid fa-user-check"></i><span>Teacher Assignments</span></a>
            <a href="<?= BASE_URL ?>/admin/staff/index.php"><i class="fa-solid fa-users-gear"></i><span>Staff & Payroll</span></a>
            <a href="<?= BASE_URL ?>/admin/staff/hr.php"><i class="fa-solid fa-hand-holding-dollar"></i><span>Loans & Leave</span></a>
            <a href="<?= BASE_URL ?>/admin/classes/index.php"><i class="fa-solid fa-school"></i><span>Classes & Sections</span></a>
            <a href="<?= BASE_URL ?>/admin/subjects/index.php"><i class="fa-solid fa-book-open-reader"></i><span>Subjects</span></a>
            <a href="<?= BASE_URL ?>/admin/attendance/index.php"><i class="fa-solid fa-calendar-check"></i><span>Attendance</span></a>
            <a href="<?= BASE_URL ?>/admin/examinations/index.php"><i class="fa-solid fa-square-poll-vertical"></i><span>Examinations</span></a>
            <a href="<?= BASE_URL ?>/admin/examinations/results.php"><i class="fa-solid fa-award"></i><span>Results</span></a>
            <a href="<?= BASE_URL ?>/admin/diary/index.php"><i class="fa-solid fa-book-open"></i><span>Digital Diary</span></a>
            <a href="<?= BASE_URL ?>/admin/timetable/index.php"><i class="fa-solid fa-table-list"></i><span>Timetable</span></a>
        </div>
        <div class="nav-section">
            <span>Finance</span>
            <a href="<?= BASE_URL ?>/admin/fees/index.php"><i class="fa-solid fa-coins"></i><span>Fee Management</span></a>
            <a href="<?= BASE_URL ?>/admin/fees/documents.php"><i class="fa-solid fa-receipt"></i><span>Challans & Receipts</span></a>
            <a href="<?= BASE_URL ?>/admin/fees/advance.php"><i class="fa-solid fa-sack-dollar"></i><span>Advance Balances</span></a>
            <a href="<?= BASE_URL ?>/admin/finance/expenses.php"><i class="fa-solid fa-wallet"></i><span>Expenses</span></a>
            <a href="<?= BASE_URL ?>/admin/finance/ledger.php"><i class="fa-solid fa-book"></i><span>Financial Ledger</span></a>
        </div>
        <div class="nav-section">
            <span>Communication</span>
            <a href="<?= BASE_URL ?>/admin/communication/announcements.php"><i class="fa-solid fa-bullhorn"></i><span>Announcements</span></a>
            <a href="<?= BASE_URL ?>/admin/communication/messages.php"><i class="fa-solid fa-comments"></i><span>Messages</span></a>
            <a href="<?= BASE_URL ?>/admin/communication/integrations.php"><i class="fa-solid fa-mobile-screen"></i><span>WhatsApp & SMS</span></a>
        </div>
        <div class="nav-section">
            <span>System</span>
            <a href="<?= BASE_URL ?>/admin/analytics/index.php"><i class="fa-solid fa-chart-line"></i><span>Analytics</span></a>
            <a href="<?= BASE_URL ?>/admin/logs/index.php"><i class="fa-solid fa-clock-rotate-left"></i><span>Activity Logs</span></a>
            <a href="<?= BASE_URL ?>/ai/index.php"><i class="fa-solid fa-wand-magic-sparkles"></i><span>AI Assistant</span></a>
            <a href="<?= BASE_URL ?>/admin/website/index.php"><i class="fa-solid fa-globe"></i><span>Website CMS</span></a>
            <a href="<?= BASE_URL ?>/admin/users/index.php"><i class="fa-solid fa-user-gear"></i><span>User Management</span></a>
            <a href="<?= BASE_URL ?>/admin/roles/index.php"><i class="fa-solid fa-shield-halved"></i><span>Roles & Permissions</span></a>
            <a href="<?= BASE_URL ?>/admin/academic-years/index.php"><i class="fa-solid fa-calendar-days"></i><span>Academic Years</span></a>
            <a href="<?= BASE_URL ?>/admin/settings/index.php"><i class="fa-solid fa-gear"></i><span>Settings</span></a>
        </div>
    </nav>
</aside>
