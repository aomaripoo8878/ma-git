<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $requester_name = $_POST['requester_name'] ?? '';
  $department = $_POST['department'] ?? '';
  $item_name = $_POST['item_name'] ?? '';
  $problem_description = $_POST['problem_description'] ?? '';
  $employee_code = $_SESSION['employee_code'] ?? '';

  $image_path = '';
  if (!empty($_FILES['image']['name'])) {
    $uploadDir = 'uploads/';
    if (!file_exists($uploadDir)) {
      mkdir($uploadDir, 0777, true);
    }
    $imageName = basename($_FILES['image']['name']);
    $targetPath = $uploadDir . time() . '_' . $imageName;

    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
      $image_path = $targetPath;
    }
  }

  $stmt = $conn->prepare("INSERT INTO repairs (requester_name, department, item_name, problem_description, image_path, status, request_date, employee_code)
                          VALUES (?, ?, ?, ?, ?, 'รอดำเนินการ', NOW(), ?)");
  $stmt->bind_param("ssssss", $requester_name, $department, $item_name, $problem_description, $image_path, $employee_code);
  if ($stmt->execute()) {
    $success = true;
  }
  $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8">
  <title>แจ้งซ่อม</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    body {
      background: #f8f9fa;
    }

    .form-container {
      max-width: 600px;
      margin: 50px auto;
      background: #fff;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
  </style>
</head>

<body>
  <div class="container">
    <div class="form-container">
      <h3 class="mb-4 text-center">ฟอร์มแจ้งซ่อม</h3>

      <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
          <label for="requester_name" class="form-label">ชื่อ-นามสกุลผู้แจ้ง</label>
          <input type="text" name="requester_name" id="requester_name" class="form-control" required>
        </div>
        <div class="mb-3">
          <label for="department" class="form-label">แผนก</label>
          <input type="text" name="department" id="department" class="form-control" required>
        </div>
        <div class="mb-3">
          <label for="item_name" class="form-label">อุปกรณ์ที่เสีย</label>
          <input type="text" name="item_name" id="item_name" class="form-control" required>
        </div>
        <div class="mb-3">
          <label for="problem_description" class="form-label">อาการ</label>
          <textarea name="problem_description" id="problem_description" rows="4" class="form-control"
            required></textarea>
        </div>
        <div class="mb-3">
          <label for="image" class="form-label">แนบรูปภาพ (ถ้ามี)</label>
          <input type="file" name="image" id="image" class="form-control" accept="image/*">
        </div>
        <button type="submit" class="btn btn-success w-100">ส่งแจ้งซ่อม</button>
      </form>
    </div>
  </div>

  <?php if ($success): ?>
    <script>
      Swal.fire({
        icon: 'success',
        title: 'แจ้งซ่อมสำเร็จ',
        text: 'ระบบได้รับการแจ้งซ่อมของคุณแล้ว',
        confirmButtonText: 'ตกลง'
      }).then(() => {
        window.location.href = 'repair_list.php';
      });
    </script>
  <?php endif; ?>
</body>

</html>