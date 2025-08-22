<?php
session_start();
include 'style.php';
include 'nav.php';
require 'db.php';

// ตรวจสอบสิทธิ์ผู้ดูแลระบบ
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header('Location: login.php');
  exit;
}

// ฟังก์ชันสำหรับป้องกัน XSS
function e($str)
{
  return htmlspecialchars($str, ENT_QUOTES);
}

// --- HANDLE DELETE MULTI (ลบหลายรายการ) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
  if (!empty($_POST['delete_ids']) && is_array($_POST['delete_ids'])) {
    $ids = $_POST['delete_ids'];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("DELETE FROM repairs WHERE id IN ($placeholders)");
    // 'i' สำหรับ integer, str_repeat เพื่อสร้าง string type ให้ตรงกับจำนวน ID
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    if ($stmt->execute()) {
      $_SESSION['success'] = "ลบข้อมูลสำเร็จ";
    } else {
      $_SESSION['error'] = "เกิดข้อผิดพลาดในการลบข้อมูล: " . $stmt->error; // เพิ่มรายละเอียดข้อผิดพลาด
    }
    $stmt->close();
  } else {
    $_SESSION['error'] = "กรุณาเลือกข้อมูลที่ต้องการลบ";
  }
  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}

// --- HANDLE SINGLE DELETE (ลบรายการเดียว) ---
if (isset($_GET['delete_id'])) {
  $id = (int) $_GET['delete_id'];
  $stmt = $conn->prepare("DELETE FROM repairs WHERE id = ?");
  $stmt->bind_param("i", $id);
  if ($stmt->execute()) {
    $_SESSION['success'] = "ลบข้อมูลสำเร็จ";
  } else {
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการลบข้อมูล: " . $stmt->error; // เพิ่มรายละเอียดข้อผิดพลาด
  }
  $stmt->close();
  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}

// --- HANDLE UPDATE (อัปเดตข้อมูล) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'])) {
  $id = (int) $_POST['update_id'];
  $requester_name = $_POST['requester_name'] ?? '';
  $department = $_POST['department'] ?? '';
  $item_name = $_POST['item_name'] ?? '';
  $problem_description = $_POST['problem_description'] ?? '';
  $status = $_POST['status'] ?? '';

  $img_path = '';
  $uploadDir = 'uploads/';

  // จัดการการอัปโหลดรูปภาพ
  if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['image']['tmp_name'];
    $fileName = basename($_FILES['image']['name']);
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];

    if (in_array($ext, $allowed)) {
      $newFileName = uniqid('img_', true) . '.' . $ext;
      $dest_path = $uploadDir . $newFileName;
      if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
      }
      if (move_uploaded_file($fileTmpPath, $dest_path)) {
        $img_path = $dest_path;
      } else {
        $_SESSION['error'] = "อัปโหลดไฟล์ล้มเหลว";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
      }
    } else {
      $_SESSION['error'] = "รองรับเฉพาะไฟล์ jpg, jpeg, png, gif เท่านั้น";
      header("Location: " . $_SERVER['PHP_SELF']);
      exit;
    }
  }

  // เตรียม SQL query สำหรับอัปเดต
  if ($img_path) {
    $sql = "UPDATE repairs SET requester_name=?, department=?, item_name=?, problem_description=?, status=?, image_path=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssi", $requester_name, $department, $item_name, $problem_description, $status, $img_path, $id);
  } else {
    $sql = "UPDATE repairs SET requester_name=?, department=?, item_name=?, problem_description=?, status=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssi", $requester_name, $department, $item_name, $problem_description, $status, $id);
  }

  if ($stmt->execute()) {
    $_SESSION['success'] = "อัปเดตข้อมูลสำเร็จ";
  } else {
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการอัปเดตข้อมูล: " . $stmt->error; // เพิ่มรายละเอียดข้อผิดพลาด
  }
  $stmt->close();
  header("Location: " . $_SERVER['PHP_SELF']);
  exit;
}

// --- FETCH DATA (ดึงข้อมูลพร้อมรองรับการค้นหา) ---
$search_query = $_GET['search_query'] ?? ''; // รับค่าคำค้นหาจาก URL

$sql = "SELECT * FROM repairs";
$where_clauses = [];
$params = [];
$types = '';

if ($search_query) {
  $search_term = '%' . $search_query . '%';
  // ค้นหาจากหลายคอลัมน์: ชื่อผู้แจ้ง, แผนก, ชื่ออุปกรณ์, สถานะ, รายละเอียดปัญหา
  $where_clauses[] = "(requester_name LIKE ? OR department LIKE ? OR item_name LIKE ? OR status LIKE ? OR problem_description LIKE ?)";
  // เพิ่ม $search_term เข้าไปใน params 5 ครั้ง สำหรับแต่ละ ?
  $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term, $search_term]);
  $types .= 'sssss'; // 's' สำหรับ string, 5 ตัวสำหรับ 5 คอลัมน์
}

if (!empty($where_clauses)) {
  $sql .= " WHERE " . implode(' AND ', $where_clauses);
}

$sql .= " ORDER BY id DESC"; // เรียงลำดับตาม ID ล่าสุดเสมอ

// ใช้ Prepared Statement เพื่อความปลอดภัยและประสิทธิภาพ
if ($params) {
  $stmt = $conn->prepare($sql);
  if ($stmt === false) {
    die('Prepare failed: ' . htmlspecialchars($conn->error));
  }
  // bind_param ด้วยค่าที่เตรียมไว้
  $stmt->bind_param($types, ...$params);
  $stmt->execute();
  $result = $stmt->get_result(); // รับผลลัพธ์จาก Prepared Statement
} else {
  // ถ้าไม่มีคำค้นหา ก็รันคิวรี่ปกติโดยไม่ต้องใช้ Prepared Statement สำหรับ SELECT *
  $result = $conn->query($sql);
}

// ตรวจสอบว่าคิวรี่สำเร็จหรือไม่
if ($result === false) {
  die("Query failed: " . htmlspecialchars($conn->error));
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8" />
  <title>หน้าผู้ดูแลระบบ</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;700&display=swap" rel="stylesheet">


  <style>
    body {
      background-color: #f8f9fa;
      font-family: 'Kanit', sans-serif;
      /* ใช้ฟอนต์ Kanit */
    }

    h2 {
      color: #0d6efd;
      margin-bottom: 1.5rem;
      font-weight: 700;
      text-align: center;
    }

    .table thead {
      background-color: #e7f1ff;
    }

    .table-striped>tbody>tr:nth-of-type(odd) {
      background-color: #f9fbff;
    }

    .btn-primary {
      background-color: #0d6efd;
      border: none;
    }

    .btn-primary:hover {
      background-color: #0b5ed7;
    }

    .btn-warning {
      background-color: #ffc107;
      border: none;
      color: #212529;
    }

    .btn-warning:hover {
      background-color: #ffca2c;
      color: #212529;
    }

    .btn-danger {
      background-color: #dc3545;
      border: none;
    }

    .btn-danger:hover {
      background-color: #bb2d3b;
    }

    .modal-header {
      background-color: #0d6efd;
      color: white;
      font-weight: 700;
      border-bottom: none;
    }

    .modal-footer {
      border-top: none;
    }

    .img-thumbnail {
      border-radius: 8px;
      box-shadow: 0 2px 6px rgb(13 110 253 / 0.3);
    }

    .form-control:focus {
      border-color: #0d6efd;
      box-shadow: 0 0 8px rgb(13 110 253 / 0.4);
    }

    .form-select:focus {
      border-color: #0d6efd;
      box-shadow: 0 0 8px rgb(13 110 253 / 0.4);
    }

    .container {
      max-width: 1200px;
      background: white;
      padding: 2rem;
      border-radius: 12px;
      box-shadow: 0 8px 16px rgb(0 0 0 / 0.1);
      margin-top: 40px;
      margin-bottom: 40px;
    }

    #select_all {
      cursor: pointer;
    }
  </style>
</head>

<body>

  <div class="container">
    <h2>Admin/จัดการข้อมูลแจ้งซ่อม</h2>

    <form method="GET" class="mb-3">
      <div class="input-group">
        <input type="search" class="form-control"
          placeholder="ค้นหาด้วยชื่อผู้แจ้ง, แผนก, ชื่ออุปกรณ์, สถานะ หรือรายละเอียดปัญหา" name="search_query"
          value="<?= htmlspecialchars($_GET['search_query'] ?? '') ?>">
        <button class="btn btn-primary" type="submit">ค้นหา</button>
        <?php if (isset($_GET['search_query']) && $_GET['search_query'] != ''): ?>
          <a href="admin_dashboard.php" class="btn btn-secondary">ล้างการค้นหา</a>
        <?php endif; ?>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-bordered table-striped align-middle text-center">
        <thead>
          <tr>
            <th style="width: 40px;"><input type="checkbox" id="select_all" title="เลือกทั้งหมด"></th>
            <th>ชื่อผู้แจ้ง</th>
            <th>แผนก</th>
            <th>ชื่ออุปกรณ์</th>
            <th>รายละเอียดปัญหา</th>
            <th style="width: 120px;">รูปภาพ</th>
            <th>สถานะ</th>
            <th style="width: 90px;">แก้ไข</th>
            <th style="width: 90px;">ลบ</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
              <td><input type="checkbox" name="delete_ids[]" value="<?= $row['id'] ?>"></td>
              <td><?= e($row['requester_name']) ?></td>
              <td><?= e($row['department']) ?></td>
              <td><?= e($row['item_name']) ?></td>
              <td class="text-start"><?= e($row['problem_description']) ?></td>
              <td>
                <?php if ($row['image_path'] && file_exists($row['image_path'])): ?>
                  <img src="<?= e($row['image_path']) ?>" alt="รูปภาพ" class="img-thumbnail" style="max-width: 100px;">
                <?php else: ?>
                  <span class="text-muted">ไม่มีรูป</span>
                <?php endif; ?>
              </td>
              <td><?= e($row['status']) ?></td>
              <td>
                <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal"
                  data-bs-target="#editModal<?= $row['id'] ?>">แก้ไข</button>
              </td>
              <td>
                <button type="button" class="btn btn-danger btn-sm"
                  onclick="confirmDeleteSingle(<?= $row['id'] ?>)">ลบ</button>
              </td>
            </tr>

            <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1"
              aria-labelledby="editModalLabel<?= $row['id'] ?>" aria-hidden="true">
              <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                  <form method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                      <h5 class="modal-title" id="editModalLabel<?= $row['id'] ?>">แก้ไขข้อมูล ID: <?= $row['id'] ?>
                      </h5>
                      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                      <input type="hidden" name="update_id" value="<?= $row['id'] ?>">

                      <div class="mb-3">
                        <label class="form-label">ชื่อผู้แจ้ง</label>
                        <input type="text" name="requester_name" class="form-control"
                          value="<?= e($row['requester_name']) ?>" required>
                      </div>

                      <div class="mb-3">
                        <label class="form-label">แผนก</label>
                        <input type="text" name="department" class="form-control" value="<?= e($row['department']) ?>"
                          required>
                      </div>

                      <div class="mb-3">
                        <label class="form-label">ชื่ออุปกรณ์</label>
                        <input type="text" name="item_name" class="form-control" value="<?= e($row['item_name']) ?>"
                          required>
                      </div>

                      <div class="mb-3">
                        <label class="form-label">รายละเอียดปัญหา</label>
                        <textarea name="problem_description" class="form-control" rows="4"
                          required><?= e($row['problem_description']) ?></textarea>
                      </div>

                      <div class="mb-3">
                        <label class="form-label">สถานะ</label>
                        <select name="status" class="form-select" required>
                          <?php
                          $statuses = ['รอดำเนินการ', 'กำลังดำเนินการ', 'เสร็จสิ้น', 'ยกเลิก'];
                          foreach ($statuses as $st) {
                            $sel = $row['status'] === $st ? 'selected' : '';
                            echo "<option value=\"" . e($st) . "\" $sel>$st</option>";
                          }
                          ?>
                        </select>
                      </div>

                      <div class="mb-3">
                        <label class="form-label">รูปภาพเดิม</label><br>
                        <?php if ($row['image_path'] && file_exists($row['image_path'])): ?>
                          <img src="<?= e($row['image_path']) ?>" alt="รูปภาพ" class="img-thumbnail"
                            style="max-width: 200px;">
                        <?php else: ?>
                          <span class="text-muted">ไม่มีรูปภาพ</span>
                        <?php endif; ?>
                      </div>

                      <div class="mb-3">
                        <label class="form-label">อัปโหลดรูปใหม่ (ถ้ามี)</label>
                        <input type="file" name="image" accept="image/*" class="form-control">
                      </div>
                    </div>

                    <div class="modal-footer">
                      <button type="submit" class="btn btn-success">บันทึก</button>
                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <form method="POST" onsubmit="return confirmDeleteSelected()" class="mt-3">
      <button type="submit" name="delete_selected" class="btn btn-danger">ลบรายการที่เลือก</button>
    </form>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    // เลือก/ไม่เลือก ทุก checkbox
    document.getElementById('select_all').addEventListener('change', function () {
      const checked = this.checked;
      document.querySelectorAll('input[name="delete_ids[]"]').forEach(cb => cb.checked = checked);
    });

    // ลบรายการเดียวด้วย SweetAlert confirm + redirect
    function confirmDeleteSingle(id) {
      Swal.fire({
        title: 'คุณแน่ใจว่าต้องการลบรายการนี้หรือไม่?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'ลบ',
        cancelButtonText: 'ยกเลิก'
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = '?delete_id=' + id;
        }
      });
    }

    // ลบหลายรายการด้วย SweetAlert confirm
    function confirmDeleteSelected() {
      const checked = document.querySelectorAll('input[name="delete_ids[]"]:checked').length;
      if (checked === 0) {
        Swal.fire({
          icon: 'error',
          title: 'ผิดพลาด',
          text: 'กรุณาเลือกข้อมูลที่ต้องการลบ',
          timer: 2000,
          timerProgressBar: true,
          showConfirmButton: false
        });
        return false;
      }
      return Swal.fire({
        title: 'คุณแน่ใจว่าต้องการลบรายการที่เลือกหรือไม่?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'ลบ',
        cancelButtonText: 'ยกเลิก'
      }).then((result) => {
        return result.isConfirmed;
      });
    }
  </script>

  <script>
    // แสดง SweetAlert แจ้งเตือนจาก PHP session
    <?php if (isset($_SESSION['success'])): ?>
      Swal.fire({
        icon: 'success',
        title: 'สำเร็จ',
        text: <?= json_encode($_SESSION['success']) ?>,
        timer: 2000,
        timerProgressBar: true,
        showConfirmButton: false,
      });
      <?php unset($_SESSION['success']); endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
      Swal.fire({
        icon: 'error',
        title: 'เกิดข้อผิดพลาด',
        text: <?= json_encode($_SESSION['error']) ?>,
        timer: 3000,
        timerProgressBar: true,
        showConfirmButton: false,
      });
      <?php unset($_SESSION['error']); endif; ?>
  </script>

</body>

</html>

<?php
include 'footer.php';

$conn->close();
?>