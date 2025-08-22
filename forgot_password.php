<?php
include 'style.php';
require 'db.php';

$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $employee_code = trim($_POST['employee_code'] ?? '');

  if (empty($employee_code)) {
    $errors[] = "กรุณากรอกรหัสพนักงาน";
  } else {
    $stmt = $conn->prepare("SELECT id FROM repairs3 WHERE employee_code = ?");
    $stmt->bind_param("s", $employee_code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
      // สร้างรหัสผ่านใหม่แบบสุ่ม
      $new_password = substr(str_shuffle('abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789'), 0, 8);
      $hashed = password_hash($new_password, PASSWORD_DEFAULT);

      $update = $conn->prepare("UPDATE repairs3 SET password_hash = ? WHERE id = ?");
      $update->bind_param("si", $hashed, $row['id']);
      $update->execute();

      $success = "รีเซ็ตรหัสผ่านสำเร็จ! <br> รหัสผ่านใหม่ของคุณคือ: <strong>$new_password</strong> <br> กรุณาเข้าสู่ระบบและเปลี่ยนรหัสผ่านทันที";
    } else {
      $errors[] = "ไม่พบรหัสพนักงานในระบบ";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8">
  <title>ลืมรหัสผ่าน - ระบบแจ้งซ่อม</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>

<body class="bg-light">
  <div class="container mt-5" style="max-width: 500px;">
    <h3 class="text-center mb-4">ลืมรหัสผ่าน</h3>

    <?php if ($success): ?>
      <div class="alert alert-success text-center"><?= $success ?></div>
      <div class="text-center mt-3">
        <a href="login.php" class="btn btn-primary">ไปที่หน้าเข้าสู่ระบบ</a>
      </div>
    <?php else: ?>
      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0">
            <?php foreach ($errors as $e): ?>
              <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" action="forgot_password.php">
        <div class="mb-3">
          <label for="employee_code" class="form-label">รหัสพนักงาน</label>
          <input type="text" name="employee_code" id="employee_code" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">รีเซ็ตรหัสผ่าน</button>
      </form>
    <?php endif; ?>

    <div class="text-center mt-3">
      <a href="login.php">ย้อนกลับไปหน้าเข้าสู่ระบบ</a>
    </div>
  </div>
</body>

</html>