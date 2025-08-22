<?php
session_start();
include 'nav.php';
include 'style.php';
require 'db.php';

if (!isset($_SESSION['employee_code'])) {
  header('Location: login.php');
  exit;
}

$employee_code = $_SESSION['employee_code'];
$role = $_SESSION['role'] ?? '';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  die('ไม่พบ ID รายการที่จะแก้ไข');
}

$id = (int) $_GET['id'];

// ดึงข้อมูลรายการซ่อมจาก DB
$stmt = $conn->prepare("SELECT * FROM repairs WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
  die('ไม่พบรายการซ่อมนี้');
}

$repair = $result->fetch_assoc();
$stmt->close();

// ตรวจสอบสิทธิ์
if ($role !== 'Admin' && $repair['employee_code'] !== $employee_code) {
  die('คุณไม่มีสิทธิ์แก้ไขรายการนี้');
}

// สร้าง CSRF token
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = false;

// ประมวลผลเมื่อกดบันทึก
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $error = 'เกิดข้อผิดพลาดความปลอดภัย กรุณาลองใหม่';
  } else {
    $requester_name = trim($_POST['requester_name'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $item_name = trim($_POST['item_name'] ?? '');
    $problem_description = trim($_POST['problem_description'] ?? '');
    $status = trim($_POST['status'] ?? $repair['status']);

    $imagePath = $repair['image_path']; // เก็บ path รูปเดิมไว้ก่อน

    // ตรวจสอบและอัปโหลดไฟล์ภาพใหม่ (ถ้ามี)
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
      $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
      $fileTmpPath = $_FILES['image']['tmp_name'];
      $fileName = basename($_FILES['image']['name']);
      $fileSize = $_FILES['image']['size'];
      $fileType = mime_content_type($fileTmpPath);

      if (!in_array($fileType, $allowedTypes)) {
        $error = 'ไฟล์รูปภาพต้องเป็น jpg, png หรือ gif เท่านั้น';
      } elseif ($fileSize > 5 * 1024 * 1024) {
        $error = 'ไฟล์รูปภาพต้องมีขนาดไม่เกิน 5MB';
      } else {
        $uploadDir = 'uploads/';

        // สร้างโฟลเดอร์ถ้ายังไม่มี
        if (!is_dir($uploadDir)) {
          mkdir($uploadDir, 0755, true);
        }

        $ext = pathinfo($fileName, PATHINFO_EXTENSION);
        $newFileName = 'repair_' . $id . '_' . time() . '.' . $ext;
        $destPath = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmpPath, $destPath)) {
          // ลบไฟล์เดิมถ้ามี
          if (!empty($imagePath) && file_exists($imagePath)) {
            unlink($imagePath);
          }
          $imagePath = $destPath;
        } else {
          $error = 'เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ';
        }
      }
    }

    // ถ้าไม่มี error ให้บันทึกข้อมูลลง DB
    if (empty($error)) {
      $updateStmt = $conn->prepare("UPDATE repairs SET requester_name=?, department=?, item_name=?, problem_description=?, status=?, image_path=? WHERE id=?");
      $updateStmt->bind_param("ssssssi", $requester_name, $department, $item_name, $problem_description, $status, $imagePath, $id);

      if ($updateStmt->execute()) {
        $success = true;
        // โหลดข้อมูลใหม่มาแสดงในฟอร์ม
        $stmt = $conn->prepare("SELECT * FROM repairs WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $repair = $result->fetch_assoc();
        $stmt->close();
      } else {
        $error = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล';
      }
      $updateStmt->close();
    }
  }
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8" />
  <title>แก้ไขรายการแจ้งซ่อม</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>

<body>
  <div class="container mt-4">
    <h2>แก้ไขรายการแจ้งซ่อม #<?= htmlspecialchars($id) ?></h2>

    <?php if ($success): ?>
      <div class="alert alert-success">บันทึกข้อมูลสำเร็จ</div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

      <div class="mb-3">
        <label for="requester_name" class="form-label">ชื่อผู้แจ้ง</label>
        <input type="text" class="form-control" id="requester_name" name="requester_name" required
          value="<?= htmlspecialchars($repair['requester_name']) ?>">
      </div>

      <div class="mb-3">
        <label for="department" class="form-label">แผนก</label>
        <input type="text" class="form-control" id="department" name="department" required
          value="<?= htmlspecialchars($repair['department']) ?>">
      </div>

      <div class="mb-3">
        <label for="item_name" class="form-label">อุปกรณ์</label>
        <input type="text" class="form-control" id="item_name" name="item_name" required
          value="<?= htmlspecialchars($repair['item_name']) ?>">
      </div>

      <div class="mb-3">
        <label for="problem_description" class="form-label">รายละเอียดปัญหา</label>
        <textarea class="form-control" id="problem_description" name="problem_description" rows="4"
          required><?= htmlspecialchars($repair['problem_description']) ?></textarea>
      </div>

      <div class="mb-3">
        <label class="form-label">รูปภาพปัจจุบัน</label><br>
        <?php if (!empty($repair['image_path']) && file_exists($repair['image_path'])): ?>
          <img src="<?= htmlspecialchars($repair['image_path']) ?>" alt="รูปภาพแจ้งซ่อม"
            style="max-width:150px; max-height:150px;">
        <?php else: ?>
          <p>- ไม่มีรูปภาพ -</p>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label for="image" class="form-label">เปลี่ยน / อัปโหลดรูปภาพใหม่ (ถ้ามี)</label>
        <input class="form-control" type="file" id="image" name="image" accept="image/*">
      </div>

      <?php if ($role === 'Admin'): ?>
        <div class="mb-3">
          <label for="status" class="form-label">สถานะ</label>
          <select class="form-select" id="status" name="status" required>
            <?php
            $statuses = ['รอดำเนินการ', 'กำลังดำเนินการ', 'เสร็จสิ้น'];
            foreach ($statuses as $s):
              ?>
              <option value="<?= $s ?>" <?= ($repair['status'] === $s) ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php else: ?>
        <input type="hidden" name="status" value="<?= htmlspecialchars($repair['status']) ?>">
      <?php endif; ?>

      <button type="submit" class="btn btn-primary">บันทึก</button>
      <a href="repair_list.php" class="btn btn-secondary">ยกเลิก</a>
    </form>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
      document.getElementById('editRepairForm').addEventListener('submit', function (e) {
        e.preventDefault(); // ยกเลิกการ submit ปกติ

        const form = e.target;
        const formData = new FormData(form);

        fetch(form.action, {
          method: 'POST',
          body: formData
        })
          .then(res => res.json())
          .then(data => {
            if (data.success) {
              Swal.fire({
                icon: 'success',
                title: 'บันทึกข้อมูลสำเร็จ',
                confirmButtonText: 'ตกลง'
              }).then(() => {
                window.location.href = 'repair_list.php';  // กลับไปหน้ารายการ
              });
            } else {
              Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด',
                text: data.message || 'ไม่สามารถบันทึกข้อมูลได้'
              });
            }
          })
          .catch(() => {
            Swal.fire({
              icon: 'error',
              title: 'เกิดข้อผิดพลาด',
              text: 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้'
            });
          });
      });
    </script>

  </div>
</body>

</html>