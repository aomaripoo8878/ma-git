<?php
include 'style.php';

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
?>

<header>
  <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #2c2f33;">
    <div class="container">


      <!-- ซ้าย: โลโก้/ชื่อระบบ -->
      <a class="navbar-brand fw-bold text-warning" href="index.php">
        <i class="bi bi-tools me-2"></i> ระบบแจ้งซ่อม
      </a>

      <!-- ปุ่ม toggle บนมือถือ -->
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>

      </button>

      <!-- ขวา: ปุ่มต่าง ๆ -->
      <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
        <ul class="navbar-nav gap-2 align-items-center">



          <?php if (!isset($_SESSION['employee_code'])): ?>
            <!-- ยังไม่ล็อกอิน -->
            <li class="nav-item">
              <a href="login.php" class="btn btn-outline-warning btn-sm">
                <i class="bi bi-box-arrow-in-right me-1"></i> เข้าสู่ระบบ
              </a>
            </li>
            <li class="nav-item">
              <a href="register.php" class="btn btn-warning btn-sm text-dark fw-semibold">
                <i class="bi bi-person-plus-fill me-1"></i> สมัครสมาชิก
              </a>
            </li>
          <?php else: ?>
            <!-- ล็อกอินแล้ว -->
            <li class="nav-item">
              <a href="change_password.php" class="btn btn-warning btn-sm">
                <i class="bi bi-key-fill me-1"></i> เปลี่ยนรหัสผ่าน
              </a>
            </li>
            <li class="nav-item">
              <a href="logout.php" class="btn btn-danger btn-sm">
                <i class="bi bi-box-arrow-right me-1"></i> ออกจากระบบ
              </a>
            </li><!-- ปุ่มย้อนกลับ -->
            <li class="nav-item">
              <a href="javascript:history.back()" class="btn btn-secondary btn-sm">
                <i class="bi bi-arrow-left-circle me-1"></i> ย้อนกลับ
              </a>
            </li>


          <?php endif; ?>

        </ul>
      </div>
    </div>
  </nav>
</header>