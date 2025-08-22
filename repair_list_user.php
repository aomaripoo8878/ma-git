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
        <div class="card text-center cursor-pointer" style="min-width: 12rem;"
          onclick="filterByStatus('<?= htmlspecialchars($status, ENT_QUOTES) ?>')">
          <div class="card-body">
            <h5 class="card-title"><?= htmlspecialchars($status) ?></h5>
            <span class="status-badge <?= $badgeClass ?>"><?= $count ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <h2 class="mb-3" id="tableTitle">รายการแจ้งซ่อมทั้งหมด</h2>

    <div class="table-responsive">
      <table class="table table-bordered table-hover align-middle text-center" id="repairTable">
        <thead class="table-primary">
          <tr>
            <th>#</th>
            <th>ชื่อผู้แจ้ง</th>
            <th>แผนก</th>
            <th>อุปกรณ์</th>
            <th>รายละเอียด</th>
            <th>รูปภาพ</th>
            <th>วันที่แจ้ง</th>
            <th>สถานะ</th>
            <th>จัดการ</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($result && $result->num_rows > 0):
            $i = 1;
            while ($row = $result->fetch_assoc()):
              $canEdit = ($role === 'Admin' || $employee_code === $row['employee_code']);
              $statusClass = match ($row['status']) {
                'รอดำเนินการ' => 'status-pending',
                'กำลังดำเนินการ' => 'status-inprogress',
                'เสร็จสิ้น' => 'status-completed',
                default => '',
              };
              ?>
              <tr data-status="<?= htmlspecialchars($row['status'], ENT_QUOTES) ?>" id="row-<?= $row['id'] ?>">
                <td><?= $i++ ?></td>
                <td><?= htmlspecialchars($row['requester_name']) ?></td>
                <td><?= htmlspecialchars($row['department']) ?></td>
                <td><?= htmlspecialchars($row['item_name']) ?></td>
                <td style="max-width: 250px; word-wrap: break-word;">
                  <?= nl2br(htmlspecialchars($row['problem_description'])) ?>
                </td>
                <td>
                  <?php if (!empty($row['image_path']) && file_exists($row['image_path'])): ?>
                    <a href="<?= htmlspecialchars($row['image_path']) ?>" target="_blank" rel="noopener noreferrer">
                      <img src="<?= htmlspecialchars($row['image_path']) ?>" alt="รูปภาพ" class="img-thumbnail">
                    </a>
                  <?php else: ?>
                    -
                  <?php endif; ?>
                </td>
                <td><?= date('d/m/Y H:i', strtotime($row['request_date'])) ?></td>
                <td><span class="status-badge <?= $statusClass ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                <td>
                  <?php if ($canEdit): ?>
                    <a href="edit_repair_user.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-primary mb-1">แก้ไข</a>
                    <button class="btn btn-sm btn-danger" onclick="deleteRepair(<?= $row['id'] ?>)">ลบ</button>
                  <?php else: ?>
                    -
                  <?php endif; ?>
                </td>
              </tr>
              <?php
            endwhile;
          else: ?>
            <tr>
              <td colspan="9" class="text-center">ไม่มีรายการแจ้งซ่อม</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
      <div class="text-center mt-4">
        <a href="repair.php" class="btn btn-secondary btn-lg">
          ⬅ กลับไปหน้าหลัก
        </a>
      </div>
    </div>

  </div>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    // กรองตารางตามสถานะโดยแสดงแถวที่ตรงกับสถานะที่เลือก
    function filterByStatus(status) {
      const table = document.getElementById('repairTable');
      const rows = table.querySelectorAll('tbody tr');
      let visibleCount = 0;

      document.getElementById('tableTitle').textContent = `รายการแจ้งซ่อม (สถานะ: ${status})`;

      rows.forEach(row => {
        if (row.dataset.status === status) {
          row.style.display = '';
          visibleCount++;
        } else {
          row.style.display = 'none';
        }
      });

      if (visibleCount === 0) {
        const tbody = table.querySelector('tbody');
        const colCount = table.querySelectorAll('thead th').length;
        tbody.innerHTML = `<tr><td colspan="${colCount}" class="text-center">ไม่พบรายการสถานะ "${status}"</td></tr>`;
      }
    }

    // ลบรายการแจ้งซ่อม
    function deleteRepair(id) {
      Swal.fire({
        title: 'ลบข้อมูล?',
        text: 'คุณแน่ใจหรือไม่ว่าต้องการลบรายการนี้?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'ใช่, ลบเลย',
        cancelButtonText: 'ยกเลิก'
      }).then((result) => {
        if (result.isConfirmed) {
          fetch('delete_repair_user.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'id=' + encodeURIComponent(id) + '&csrf_token=<?= $_SESSION['csrf_token'] ?>'
          })
            .then(res => res.json())
            .then(data => {
              if (data.success) {
                Swal.fire('ลบแล้ว!', '', 'success');
                const row = document.getElementById('row-' + id);
                if (row) row.remove();
              } else {
                Swal.fire('เกิดข้อผิดพลาด', data.message || 'ไม่สามารถลบข้อมูลได้', 'error');
              }
            })
            .catch(() => {
              Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์', 'error');
            });
        }
      });
    }
  </script>
</body>

</html>