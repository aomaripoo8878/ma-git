<?php
session_start();
include 'style.php';
require 'db.php';

// ตรวจสอบล็อกอิน
if (!isset($_SESSION['employee_code'])) {
  header('Location: login.php');
  exit;
}

$employee_code = $_SESSION['employee_code'];
$role = $_SESSION['role'] ?? 'User';

// สร้าง CSRF Token ถ้ายังไม่มี
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ดึงข้อมูลสรุปสถานะ
$statusCounts = ['รอดำเนินการ' => 0, 'กำลังดำเนินการ' => 0, 'เสร็จสิ้น' => 0];
$sqlCount = "SELECT status, COUNT(*) as count FROM repairs GROUP BY status";
$resultCount = $conn->query($sqlCount);
if ($resultCount) {
  while ($row = $resultCount->fetch_assoc()) {
    if (isset($statusCounts[$row['status']])) {
      $statusCounts[$row['status']] = (int) $row['count'];
    }
  }
}

// ดึงข้อมูลแจ้งซ่อมทั้งหมด
$sql = "SELECT * FROM repairs ORDER BY request_date DESC";
$result = $conn->query($sql);

?>
<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8" />
  <title>สรุปสถานะและรายการแจ้งซ่อม</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    .status-badge {
      padding: 6px 14px;
      border-radius: 20px;
      font-weight: bold;
      color: white;
      user-select: none;
    }

    .status-pending {
      background-color: #ffc107;
      color: #000;
    }

    .status-inprogress {
      background-color: #17a2b8;
    }

    .status-completed {
      background-color: #28a745;
    }

    .img-thumbnail {
      max-width: 100px;
      max-height: 100px;
      object-fit: contain;
    }

    .cursor-pointer {
      cursor: pointer;
    }
  </style>
</head>

<body>
  <div class="container mt-4">

    <h2 class="mb-4">สรุปสถานะการแจ้งซ่อม</h2>

    <div class="d-flex gap-3 mb-4 flex-wrap">
      <?php foreach ($statusCounts as $status => $count):
        $badgeClass = match ($status) {
          'รอดำเนินการ' => 'status-pending',
          'กำลังดำเนินการ' => 'status-inprogress',
          'เสร็จสิ้น' => 'status-completed',
          default => 'bg-secondary text-white',

        };
        ?>
        <div class="card text-center cursor-pointer" style="min-width: 12rem;" <div class="card-body">
          <h5 class="card-title"><?= htmlspecialchars($status) ?></h5>
          <span class="status-badge <?= $badgeClass ?>"><?= $count ?></span>

        </div>
        <td>

        </td>
      </div>
    <?php endforeach; ?>
  </div>