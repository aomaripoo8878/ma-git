<!DOCTYPE html>
<html lang="th">
<?php
include 'style.php';
include "nav.php";
?>

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ระบบแจ้งซ่อม - หน้าแรก</title>
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="d-flex flex-column min-vh-100 bg-light">

  <div class="container text-center my-5">
    <h1 class="mb-4">ระบบแจ้งซ่อมภายใน</h1>
    <p class="mb-4">กรุณาเลือกตัวเลือกด้านล่าง</p>

    <div class="d-grid gap-3 col-6 mx-auto">
      <a href="register.php" class="btn btn-primary btn-lg">สมัครสมาชิก</a>
      <a href="login.php" class="btn btn-outline-dark btn-lg">เข้าสู่ระบบ</a>
      <a href="forgot_password.php">ลืมรหัสผ่าน</a>
    </div>
  </div>


</body>

</html>