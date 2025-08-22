<?php
session_start();
include 'style.php';
require 'db.php';

// ตรวจสอบสิทธิ์ admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header('Location: login.php');
  exit;
}

$errors = [];
$success = '';

// โหลดข้อมูลเดิมเพื่อแสดงในฟอร์ม (ถ้ามี id และยังไม่ส่ง POST)
$id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
if ($id <= 0) {
  die('ไม่พบข้อมูลที่ต้องการแก้ไข');
}

// โหลดข้อมูลแจ้งซ่อม
$stmt = $conn->prepare("SELECT requester_name, department, item_name, problem_description, status, image_path FROM repairs WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
  die('ไม่พบข้อมูลที่ต้องการแก้ไข');
}
$repair = $result->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $requester_name = trim($_POST['requester_name'] ?? '');
  $department = trim($_POST['department'] ?? '');
  $item_name = trim($_POST['item_name'] ?? '');
  $problem_description = trim($_POST['problem_description'] ?? '');
  $status = $_POST['status'] ?? '';
  $imagePath = $repair['image_path'];

  if ($requester_name === '' || $department === '' || $item_name === '' || $problem_description === '' || $status === '') {
    $errors[] = "กรุณากรอกข้อมูลให้ครบทุกช่อง";
  }

  // ตรวจสอบและอัปโหลดรูปภาพถ้ามีไฟล์ใหม่
  if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/';
    if (!file_exists($uploadDir)) {
      mkdir($uploadDir, 0777, true);
    }

    $tmpName = $_FILES['image']['tmp_name'];
    $fileName = time() . '_' . basename($_FILES['image']['name']);
    $targetPath = $uploadDir . $fileName;

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $tmpName);
    finfo_close($finfo);

    if (in_array($mimeType, $allowedTypes)) {
      if (move_uploaded_file($tmpName, $targetPath)) {
        $imagePath = $targetPath;
      } else {
        $errors[] = "อัปโหลดรูปภาพล้มเหลว";
      }
    } else {
      $errors[] = "ไฟล์ต้องเป็นรูปภาพ JPG, PNG หรือ GIF เท่านั้น";
    }
  }

  if (empty($errors)) {
    if ($imagePath !== $repair['image_path']) {
      // อัปเดตพร้อมรูปภาพใหม่
      $stmt = $conn->prepare("UPDATE repairs SET requester_name=?, department=?, item_name=?, problem_description=?, status=?, image_path=? WHERE id=?");
      $stmt->bind_param("ssssssi", $requester_name, $department, $item_name, $problem_description, $status, $imagePath, $id);
    } else {
      // อัปเดตโดยไม่เปลี่ยนรูปภาพ
      $stmt = $conn->prepare("UPDATE repairs SET requester_name=?, department=?, item_name=?, problem_description=?, status=? WHERE id=?");
      $stmt->bind_param("sssssi", $requester_name, $department, $item_name, $problem_description, $status, $id);
    }

    if ($stmt->execute()) {
      $success = "แก้ไขสำเร็จ";
      // โหลดข้อมูลใหม่แสดงในฟอร์ม
      $repair['requester_name'] = $requester_name;
      $repair['department'] = $department;
      $repair['item_name'] = $item_name;
      $repair['problem_description'] = $problem_description;
      $repair['status'] = $status;
      $repair['image_path'] = $imagePath;
    } else {
      $errors[] = "เกิดข้อผิดพลาดในการอัปเดต: " . $stmt->error;
    }
    $stmt->close();
  }
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8" />
  <title>แก้ไขรายการแจ้งซ่อม</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>

<body class="bg-light p-4">
  <div class="container" style="max-width: 700px;">
    <h3 class="mb-4">แก้ไขรายการแจ้งซ่อม (ID: <?= htmlspecialchars($id) ?>)</h3>

    <?php if ($success): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
      <a href="admin_dashboard.php" class="btn btn-primary">กลับไปหน้าแดชบอร์ด</a>
    <?php else: ?>
      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <ul>
            <?php foreach ($errors as $e): ?>
              <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">

        <div class="mb-3">
          <label>ชื่อผู้แจ้ง</label>
          <input type="text" name="requester_name" class="form-control"
            value="<?= htmlspecialchars($repair['requester_name']) ?>" required>
        </div>

        <div class="mb-3">
          <label>แผนก</label>
          <input type="text" name="department" class="form-control" value="<?= htmlspecialchars($repair['department']) ?>"
            required>
        </div>

        <div class="mb-3">
          <label>สิ่งของ</label>
          <input type="text" name="item_name" class="form-control" value="<?= htmlspecialchars($repair['item_name']) ?>"
            required>
        </div>

        <div class="mb-3">
          <label>รายละเอียดปัญหา</label>
          <textarea name="problem_description" class="form-control" rows="4"
            required><?= htmlspecialchars($repair['problem_description']) ?></textarea>
        </div>

        <div class="mb-3">
          <label>สถานะ</label>
          <select name="status" class="form-select" required>
            <option value="รอดำเนินการ" <?= $repair['status'] === 'รอดำเนินการ' ? 'selected' : '' ?>>รอดำเนินการ</option>
            <option value="กำลังดำเนินการ" <?= $repair['status'] === 'กำลังดำเนินการ' ? 'selected' : '' ?>>กำลังดำเนินการ
            </option>
            <option value="เสร็จสิ้น" <?= $repair['status'] === 'เสร็จสิ้น' ? 'selected' : '' ?>>เสร็จสิ้น</option>
          </select>
        </div>

        <div class="mb-3">
          <label>รูปภาพ (ถ้ามี)</label><br>
          <?php if (!empty($repair['image_path']) && file_exists($repair['image_path'])): ?>
            <img src="<?= htmlspecialchars($repair['image_path']) ?>" alt="รูปภาพเดิม"
              style="max-width: 200px; margin-bottom: 10px;">
            <br>
          <?php endif; ?>
          <input type="file" name="image" accept="image/*" class="form-control" />
          <small class="text-muted">ถ้าต้องการเปลี่ยนรูปภาพใหม่ให้เลือกไฟล์ใหม่</small>
        </div>

        <button type="submit" class="btn btn-primary">บันทึกการเปลี่ยนแปลง</button>
        <a href="admin_dashboard.php" class="btn btn-secondary ms-2">ยกเลิก</a>
      </form>
    <?php endif; ?>
  </div>
</body>

</html>