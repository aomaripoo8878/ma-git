<?php
require 'db.php';
session_start();

$id = $_GET['id'] ?? '';
$employee_code = $_SESSION['employee_code'] ?? '';

if ($id && $employee_code) {
  $stmt = $conn->prepare("DELETE FROM repairs WHERE id = ? AND employee_code = ?");
  $success = $stmt->execute([$id, $employee_code]);

  echo json_encode(['success' => $success]);
} else {
  echo json_encode(['success' => false, 'message' => 'ไม่สามารถลบได้']);
}
