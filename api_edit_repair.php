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
$item_name = $_POST['item_name'] ?? '';
$problem_description = $_POST['problem_description'] ?? '';

if (!$id || !$item_name || !$problem_description) {
  echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ครบ']);
  exit;
}

// ตรวจสอบเจ้าของ
$stmt = $conn->prepare("SELECT id FROM repairs WHERE id = ? AND employee_code = ?");
$stmt->bind_param("is", $id, $employee_code);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
  echo json_encode(['success' => false, 'message' => 'ไม่มีสิทธิ์แก้ไขรายการนี้']);
  exit;
}

// อัปเดตข้อมูล
$update = $conn->prepare("UPDATE repairs SET item_name = ?, problem_description = ? WHERE id = ?");
$update->bind_param("ssi", $item_name, $problem_description, $id);
$success = $update->execute();

if ($success) {
  echo json_encode(['success' => true]);
} else {
  echo json_encode(['success' => false, 'message' => 'อัปเดตข้อมูลล้มเหลว']);
}
exit;