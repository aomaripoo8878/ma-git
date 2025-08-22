<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['employee_code'])) {
  echo json_encode(['success' => false, 'message' => 'Not logged in']);
  exit;
}

$employee_code = $_SESSION['employee_code'];
$status = $_GET['status'] ?? '';

if (empty($status)) {
  echo json_encode(['success' => false, 'message' => 'ไม่พบสถานะที่เลือก']);
  exit;
}

// --- เริ่มการแก้ไข ---
// เพิ่ม 'image_path' เข้าไปในรายการคอลัมน์ที่คุณต้องการ SELECT
$stmt = $conn->prepare("SELECT id, employee_code, requester_name, department, item_name, problem_description, status, DATE_FORMAT(request_date, '%d/%m/%Y %H:%i') as request_date, image_path
                         FROM repairs
                         WHERE employee_code = ? AND status = ?
                         ORDER BY request_date DESC");
// --- สิ้นสุดการแก้ไข ---

$stmt->bind_param("ss", $employee_code, $status);
$stmt->execute();
$result = $stmt->get_result();

$repairs = [];
while ($row = $result->fetch_assoc()) {
  $repairs[] = $row; // ตอนนี้ $row จะมี 'image_path' อยู่ด้วยแล้ว
}

echo json_encode(['success' => true, 'repairs' => $repairs]);
exit; // เป็นหลักปฏิบัติที่ดีที่ควรใช้ exit หลังจากส่ง JSON response
?>