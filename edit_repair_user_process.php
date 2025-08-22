<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['employee_code'])) {
  echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบก่อน']);
  exit;
}

$employee_code = $_SESSION['employee_code'];
$role = $_SESSION['role'] ?? '';

// ตรวจสอบ Method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success' => false, 'message' => 'Method ไม่ถูกต้อง']);
  exit;
}

// ตรวจสอบ CSRF Token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
  echo json_encode(['success' => false, 'message' => 'CSRF token ไม่ถูกต้อง']);
  exit;
}

// ตรวจสอบ ID
if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
  echo json_encode(['success' => false, 'message' => 'ID ไม่ถูกต้อง']);
  exit;
}

$id = (int) $_POST['id'];

// ดึงข้อมูลรายการซ่อมจาก DB เพื่อตรวจสอบสิทธิ์และข้อมูลเดิม
$stmt = $conn->prepare("SELECT * FROM repairs WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
  echo json_encode(['success' => false, 'message' => 'ไม่พบรายการซ่อมนี้']);
  exit;
}

$repair = $result->fetch_assoc();
$stmt->close();

// ตรวจสอบสิทธิ์แก้ไข
if ($role !== 'Admin' && $repair['employee_code'] !== $employee_code) {
  echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์แก้ไขรายการนี้']);
  exit;
}

// รับค่าที่แก้ไขมา
$requester_name = trim($_POST['requester_name'] ?? '');
$department = trim($_POST['department'] ?? '');
$item_name = trim($_POST['item_name'] ?? '');
$problem_description = trim($_POST['problem_description'] ?? '');
// แอดมินเท่านั้นที่แก้ไขสถานะได้
if ($role === 'Admin' && isset($_POST['status'])) {
  $status = trim($_POST['status']);
} else {
  $status = $repair['status'];
}

$imagePath = $repair['image_path'];

// อัปโหลดภาพถ้ามีไฟล์แนบ
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
  $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
  $fileTmpPath = $_FILES['image']['tmp_name'];
  $fileName = basename($_FILES['image']['name']);
  $fileSize = $_FILES['image']['size'];
  $fileType = mime_content_type($fileTmpPath);

  if (!in_array($fileType, $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'ไฟล์รูปภาพต้องเป็น jpg, png หรือ gif เท่านั้น']);
    exit;
  }
  if ($fileSize > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'message' => 'ไฟล์รูปภาพต้องมีขนาดไม่เกิน 5MB']);
    exit;
  }

  $uploadDir = 'uploads/';
  if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
  }

  $ext = pathinfo($fileName, PATHINFO_EXTENSION);
  $newFileName = 'repair_' . $id . '_' . time() . '.' . $ext;
  $destPath = $uploadDir . $newFileName;

  if (move_uploaded_file($fileTmpPath, $destPath)) {
    // ลบไฟล์เก่า
    if (!empty($imagePath) && file_exists($imagePath)) {
      unlink($imagePath);
    }
    $imagePath = $destPath;
  } else {
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ']);
    exit;
  }
}

// อัปเดตข้อมูลใน DB
$updateStmt = $conn->prepare("UPDATE repairs SET requester_name=?, department=?, item_name=?, problem_description=?, status=?, image_path=? WHERE id=?");
$updateStmt->bind_param("ssssssi", $requester_name, $department, $item_name, $problem_description, $status, $imagePath, $id);

if ($updateStmt->execute()) {
  echo json_encode(['success' => true, 'message' => 'อัปเดตข้อมูลสำเร็จ']);
} else {
  echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล']);
}

$updateStmt->close();
$conn->close();
