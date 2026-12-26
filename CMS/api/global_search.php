<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
requireRole(['super_admin','campus_admin','accountant','teacher']);
header('Content-Type: application/json');
$q=trim($_GET['q']??'');
if(strlen($q)<2){echo json_encode(['results'=>[]]);exit;}
$like='%'.addcslashes($q,'%_\\').'%';
$results=[];
$stmt=campusDb()->prepare('SELECT id,student_number,first_name,last_name FROM students WHERE student_number LIKE :q OR first_name LIKE :q OR last_name LIKE :q OR phone LIKE :q LIMIT 8');
$stmt->execute(['q'=>$like]);
foreach($stmt->fetchAll() as $r)$results[]=['label'=>'Student: '.$r['first_name'].' '.$r['last_name'],'meta'=>$r['student_number'],'url'=>BASE_URL.'/admin/students/index.php?q='.urlencode($r['student_number'])];
$stmt=campusDb()->prepare("SELECT id,applicant_name,phone FROM admissions WHERE applicant_name LIKE :q OR phone LIKE :q LIMIT 5");
$stmt->execute(['q'=>$like]);
foreach($stmt->fetchAll() as $r)$results[]=['label'=>'Admission: '.$r['applicant_name'],'meta'=>$r['phone']??'Applicant','url'=>BASE_URL.'/admin/admissions/index.php'];
echo json_encode(['results'=>$results]);
