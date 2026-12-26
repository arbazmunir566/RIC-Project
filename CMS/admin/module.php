<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
requireLogin();
$routes=[
'students'=>'admin/students/index.php','admissions'=>'admin/admissions/index.php','teachers'=>'admin/teachers/index.php',
'classes'=>'admin/classes/index.php','attendance'=>'admin/attendance/index.php','examinations'=>'admin/examinations/index.php',
'results'=>'admin/examinations/results.php','fees'=>'admin/fees/index.php','challans'=>'admin/fees/documents.php',
'payments'=>'admin/fees/index.php','expenses'=>'admin/finance/expenses.php','announcements'=>'admin/communication/announcements.php',
'messages'=>'admin/communication/messages.php','analytics'=>'admin/analytics/index.php','settings'=>'admin/settings/index.php',
];
$module=preg_replace('/[^a-z_]/','',strtolower($_GET['module']??''));
header('Location: '.BASE_URL.'/'.($routes[$module]??'dashboard.php'),true,302);
exit;
