<?php
session_start();
include 'style.php';
require 'db.php';
include "nav.php";

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $employee_code = trim($_POST['employee_code']);
  $password = $_POST['password'];

  $stmt = $conn->prepare("SELECT id, password_hash, role FROM repairs3 WHERE employee_code = ?");
  $stmt->bind_param("s", $employee_code);
  $stmt->execute();
  $stmt->store_result();

  if ($stmt->num_rows === 1) {
    $stmt->bind_result($id, $hashed_password, $role);
    $stmt->fetch();

    if (password_verify($password, $hashed_password)) {
      $_SESSION['user_id'] = $id;
      $_SESSION['employee_code'] = $employee_code;
      $_SESSION['role'] = $role;

      if (strtolower($role) === 'admin') {
        header('Location: admin_dashboard.php');
      } else {
        header('Location: repair.php');
      }
      exit;
    } else {
      $errors[] = "รหัสผ่านไม่ถูกต้อง";
    }
  } else {
    $errors[] = "ไม่พบรหัสพนักงานนี้";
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
  <div class="container mt-5">
    <div class="card mx-auto shadow" style="max-width: 400px;">
      <div class="card-body">
        <h3 class="text-center mb-4">เข้าสู่ระบบแจ้งซ่อม</h3>

        <?php if ($errors): ?>
          <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
              <div><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
          <div class="mb-3">
            <label>รหัสพนักงาน</label>
            <input type="text" name="employee_code" class="form-control" required autofocus>
          </div>
          <div class="mb-3">
            <label>รหัสผ่าน</label>
            <input type="password" name="password" class="form-control" required minlength="6">
          </div>
          <button type="submit" class="btn btn-primary w-100">เข้าสู่ระบบ</button>
          <a href="register.php" class="btn btn-outline-secondary w-100 mt-2">สมัครสมาชิก</a>
        </form>

        <div class="text-center mt-3">
          <a href="forgot_password.php">ลืมรหัสผ่าน</a>
        </div>
      </div>
    </div>
  </div>

  <?php include "footer.php"; ?>
</body>

</html>