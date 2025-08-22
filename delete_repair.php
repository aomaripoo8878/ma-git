<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

// ตรวจสอบล็อกอิน
if (!isset($_SESSION['employee_code'])) {
  echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ']);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success' => false, 'message' => 'Method ไม่ถูกต้อง']);
  exit;
}

if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
  echo json_encode(['success' => false, 'message' => 'ID ไม่ถูกต้อง']);
  exit;
}

$id = (int) $_POST['id'];
$current_employee_code = $_SESSION['employee_code'];
$role = $_SESSION['role'] ?? 'User';

// ดึงข้อมูลรายการเพื่อตรวจสอบสิทธิ์และรูปภาพ
$stmt = $conn->prepare("SELECT employee_code, image_path FROM repairs WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
  echo json_encode(['success' => false, 'message' => 'ไม่พบรายการนี้']);
  exit;
}

$row = $result->fetch_assoc();
$stmt->close();

// ตรวจสอบสิทธิ์
if ($role !== 'Admin' && $row['employee_code'] !== $current_employee_code) {
  echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์ลบรายการนี้']);
  exit;
}

// ลบไฟล์รูปภาพถ้ามี
if (!empty($row['image_path']) && file_exists($row['image_path'])) {
  @unlink($row['image_path']);
}

// ลบข้อมูล
$stmtDelete = $conn->prepare("DELETE FROM repairs WHERE id = ?");
$stmtDelete->bind_param("i", $id);

if ($stmtDelete->execute()) {
  echo json_encode(['success' => true]);
} else {
  echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการลบข้อมูล']);
}

$stmtDelete->close();
$conn->close();
