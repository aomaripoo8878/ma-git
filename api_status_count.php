<?php
session_start();
header('Content-Type: application/json');
require 'db.php';

if (!isset($_SESSION['employee_code'])) {
  echo json_encode([
    'success' => false,
    'message' => 'คุณยังไม่ได้เข้าสู่ระบบ'
  ]);
  exit;
}

$employee_code = $_SESSION['employee_code'];

try {
  // กำหนดสถานะทั้งหมดไว้ก่อน
  $allStatuses = ['รอดำเนินการ', 'กำลังดำเนินการ', 'เสร็จสิ้น'];
  $counts = array_fill_keys($allStatuses, 0);

  $sql = "SELECT status, COUNT(*) as count FROM repairs WHERE employee_code = ? GROUP BY status";
  $stmt = $conn->prepare($sql);
  if (!$stmt) {
    throw new Exception("Prepare failed: " . $conn->error);
  }

  $stmt->bind_param("s", $employee_code);
  $stmt->execute();
  $result = $stmt->get_result();

  while ($row = $result->fetch_assoc()) {
    $status = $row['status'];
    if (isset($counts[$status])) {
      $counts[$status] = (int) $row['count'];
    }
  }

  echo json_encode([
    'success' => true,
    'counts' => $counts
  ]);
} catch (Exception $e) {
  echo json_encode([
    'success' => false,
    'message' => $e->getMessage()
  ]);
}
