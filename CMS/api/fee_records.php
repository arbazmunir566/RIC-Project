<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
requireRole(['super_admin','campus_admin','accountant']);
header('Content-Type: application/json');
$sid=(int)($_GET['student_id']??0);
if($sid<1){echo json_encode(['records'=>[]]);exit;}
$stmt=campusDb()->prepare('SELECT id,fee_month,(amount_due-amount_paid) AS balance FROM student_fees WHERE student_id=:sid AND amount_paid<amount_due ORDER BY due_date');
$stmt->execute(['sid'=>$sid]);
echo json_encode(['records'=>$stmt->fetchAll()]);
