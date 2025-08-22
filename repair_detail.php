<?php
session_start();
require 'db.php'; // เชื่อมต่อฐานข้อมูล

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header('Location: login.php');
  exit;
}

if (!isset($_GET['id'])) {
  echo "ไม่มีข้อมูลรายการซ่อมที่ระบุ";
  exit;
}

$repair_id = intval($_GET['id']);

// อัปเดต is_new = 0 ด้วย prepared statement
$stmt_update = $conn->prepare("UPDATE repairs SET is_new = 0 WHERE id = ?");
$stmt_update->bind_param("i", $repair_id);
$stmt_update->execute();
$stmt_update->close();

// ดึงข้อมูลรายละเอียดรายการซ่อม
$stmt = $conn->prepare("SELECT * FROM repairs WHERE id = ?");
$stmt->bind_param("i", $repair_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
  echo "ไม่พบรายการซ่อมที่ต้องการ";
  exit;
}

$repair = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8">
  <title>รายละเอียดรายการแจ้งซ่อม</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
  <div class="container mt-5">
    <a href="repair_list.php" class="btn btn-secondary mb-3">← กลับไปหน้ารายการแจ้งซ่อม</a>

    <div class="card shadow">
      <div class="card-header bg-primary text-white">
        <h4 class="mb-0">รายละเอียดรายการแจ้งซ่อม</h4>
      </div>
      <div class="card-body">
        <p><strong>รหัสพนักงาน:</strong> <?= htmlspecialchars($repair['employee_code']) ?></p>
        <p><strong>ชื่อผู้แจ้ง:</strong> <?= htmlspecialchars($repair['requester_name']) ?></p>
        <p><strong>แผนก:</strong> <?= htmlspecialchars($repair['department']) ?></p>
        <p><strong>รายการ:</strong> <?= htmlspecialchars($repair['item_name']) ?></p>
        <p><strong>รายละเอียดปัญหา:</strong><br> <?= nl2br(htmlspecialchars($repair['problem_description'])) ?></p>
        <p><strong>วันที่แจ้ง:</strong> <?= date('d/m/Y H:i', strtotime($repair['request_date'])) ?></p>
        <p><strong>สถานะ:</strong>
          <span class="badge 
            <?php
            switch ($repair['status']) {
              case 'รอดำเนินการ':
                echo 'bg-warning text-dark';
                break;
              case 'กำลังดำเนินการ':
                echo 'bg-info text-dark';
                break;
              case 'เสร็จสิ้น':
                echo 'bg-success';
                break;
              default:
                echo 'bg-secondary';
            }
            ?>">
            <?= htmlspecialchars($repair['status']) ?>
          </span>
        </p>
      </div>
    </div>
  </div>
</body>

</html>