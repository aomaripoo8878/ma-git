<?php
session_start();
include 'style.php';
include 'nav.php';
require 'db.php';

if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $current_password = $_POST['current_password'] ?? '';
  $new_password = $_POST['new_password'] ?? '';
  $confirm_password = $_POST['confirm_password'] ?? '';
  $user_id = $_SESSION['user_id'];

  if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
    $errors[] = 'กรุณากรอกข้อมูลให้ครบถ้วน';
  } elseif ($new_password !== $confirm_password) {
    $errors[] = 'รหัสผ่านใหม่และยืนยันรหัสไม่ตรงกัน';
  } else {
    // ดึงรหัสผ่านเดิมจากฐานข้อมูล
    $stmt = $conn->prepare("SELECT password_hash FROM repairs3 WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($password_hash);
    $stmt->fetch();
    $stmt->close();

    if (!password_verify($current_password, $password_hash)) {
      $errors[] = 'รหัสผ่านเดิมไม่ถูกต้อง';
    } else {
      // อัปเดตรหัสผ่านใหม่
      $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
      $stmt = $conn->prepare("UPDATE repairs3 SET password_hash = ? WHERE id = ?");
      $stmt->bind_param("si", $new_hash, $user_id);
      if ($stmt->execute()) {
        $success = 'เปลี่ยนรหัสผ่านสำเร็จ';
      } else {
        $errors[] = 'เกิดข้อผิดพลาดในการอัปเดต';
      }
      $stmt->close();
    }
  }
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8">
  <title>เปลี่ยนรหัสผ่าน</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
  <div class="container mt-5" style="max-width: 500px;">
    <h3 class="mb-4">เปลี่ยนรหัสผ่าน</h3>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <ul class="mb-0">
          <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert alert-success text-center"><?= $success ?></div>
    <?php endif; ?>

    <form method="POST" action="change_password.php">
      <div class="mb-3">
        <label for="current_password" class="form-label">รหัสผ่านเดิม</label>
        <input type="password" class="form-control" id="current_password" name="current_password" required>
      </div>
      <div class="mb-3">
        <label for="new_password" class="form-label">รหัสผ่านใหม่</label>
        <input type="password" class="form-control" id="new_password" name="new_password" required>
      </div>
      <div class="mb-3">
        <label for="confirm_password" class="form-label">ยืนยันรหัสผ่านใหม่</label>
        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
      </div>
      <button type="submit" class="btn btn-primary w-100">บันทึก</button>
    </form>
  </div>
</body>
<?php include 'footer.php'; ?>

</html>