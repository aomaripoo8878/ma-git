<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image']) && isset($_POST['repair_id'])) {
  $repairId = intval($_POST['repair_id']);
  $targetDir = "uploads/";

  $fileTmpPath = $_FILES["image"]["tmp_name"];
  $fileName = uniqid() . "_" . basename($_FILES["image"]["name"]);
  $targetFile = $targetDir . $fileName;

  $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
  $finfo = finfo_open(FILEINFO_MIME_TYPE);
  $mimeType = finfo_file($finfo, $fileTmpPath);
  finfo_close($finfo);

  if (!in_array($mimeType, $allowedTypes)) {
    echo "รองรับเฉพาะไฟล์รูปภาพ JPG, PNG และ GIF เท่านั้น";
    exit;
  }

  if (move_uploaded_file($fileTmpPath, $targetFile)) {
    $stmt = $conn->prepare("UPDATE repairs SET image_path=? WHERE id=?");
    $stmt->bind_param("si", $targetFile, $repairId);
    if ($stmt->execute()) {
      header("Location: repair_list.php");
      exit;
    } else {
      echo "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $stmt->error;
    }
  } else {
    echo "เกิดข้อผิดพลาดในการอัปโหลดไฟล์";
  }
} else {
  echo "ไม่สามารถอัปโหลดได้";
}
?>