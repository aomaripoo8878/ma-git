<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

// ตรวจสอบว่าผู้ใช้ล็อกอินแล้ว และมี employee_code
if (!isset($_SESSION['employee_code'])) {
  echo json_encode(['success' => false, 'message' => 'ยังไม่ได้ล็อกอิน']);
  exit;
}

$employee_code = $_SESSION['employee_code'];

// เตรียมคำสั่ง SQL เลือกเฉพาะรายการของ user นี้
$stmt = $conn->prepare("SELECT id, requester_name, department, item_name, problem_description, status, DATE_FORMAT(request_date, '%d/%m/%Y %H:%i') as request_date FROM repairs WHERE employee_code = ? ORDER BY request_date DESC");
$stmt->bind_param("s", $employee_code);
$stmt->execute();
$result = $stmt->get_result();

$repairs = [];
while ($row = $result->fetch_assoc()) {
  $repairs[] = $row;
}

echo json_encode(['success' => true, 'repairs' => $repairs]);
?>