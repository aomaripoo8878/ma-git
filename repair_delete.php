<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['employee_code'])) {
  echo json_encode(['success' => false, 'message' => 'ยังไม่ได้เข้าสู่ระบบ']);
  exit;
}

$employee_code = $_SESSION['employee_code'];
$id = $_POST['id'] ?? '';

if (!$id) {
  echo json_encode(['success' => false, 'message' => 'ไม่มี ID รายการ']);
  exit;
}

// ตรวจสอบเจ้าของข้อมูล
$stmt = $conn->prepare("SELECT employee_code FROM repairs WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row || $row['employee_code'] !== $employee_code) {
  echo json_encode(['success' => false, 'message' => 'ไม่มีสิทธิ์ลบรายการนี้']);
  exit;
}

// ลบรายการ
$del = $conn->prepare("DELETE FROM repairs WHERE id = ?");
$del->bind_param("i", $id);
$success = $del->execute();

echo json_encode(['success' => $success]);

?>