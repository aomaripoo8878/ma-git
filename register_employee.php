<?php
session_start();
include 'style.php';
require 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $employee_code = trim($_POST['employee_code'] ?? '');
  $password = $_POST['password'] ?? '';

  $stmt = $conn->prepare("SELECT id, password_hash, role FROM repairs3 WHERE employee_code = ?");
  $stmt->bind_param("s", $employee_code);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($user = $result->fetch_assoc()) {
    if (password_verify($password, $user['password_hash'])) {
      // เข้าสู่ระบบสำเร็จ
      $_SESSION['user_id'] = $user['id'];
      $_SESSION['role'] = $user['role'];
      header("Location: index.php");
      exit;
    } else {
      $error = "รหัสผ่านไม่ถูกต้อง";
    }
  } else {
    $error = "ไม่พบรหัสพนักงานนี้ในระบบ";
  }

  $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8" />
  <title>เข้าสู่ระบบ</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>

<body class="bg-light">
  <div class="container py-5" style="max-width: 400px;">
    <h2 class="mb-4">เข้าสู่ระบบ</h2>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <div class="mb-3">
        <label for="employee_code" class="form-label">รหัสพนักงาน</label>
        <input type="text" id="employee_code" name="employee_code" class="form-control" required
          value="<?= htmlspecialchars($_POST['employee_code'] ?? '') ?>" />
      </div>

      <div class="mb-3">
        <label for="password" class="form-label">รหัสผ่าน</label>
        <input type="password" id="password" name="password" class="form-control" required />
      </div>

      <button type="submit" class="btn btn-primary w-100">เข้าสู่ระบบ</button>
    </form>
  </div>
</body>

</html>