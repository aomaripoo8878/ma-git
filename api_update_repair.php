<?php
require 'db.php';
session_start();

$id = $_POST['id'] ?? '';
$item_name = trim($_POST['item_name'] ?? '');
$problem_description = trim($_POST['problem_description'] ?? '');
$employee_code = $_SESSION['employee_code'] ?? '';

if ($id && $item_name && $problem_description && $employee_code) {
  $stmt = $conn->prepare("UPDATE repairs SET item_name = ?, problem_description = ? WHERE id = ? AND employee_code = ?");
  $success = $stmt->execute([$item_name, $problem_description, $id, $employee_code]);

  echo json_encode(['success' => $success]);
} else {
  echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ครบ']);
}

