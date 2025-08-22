<?php
session_start();
require 'db.php';
include 'style.php';
include 'nav.php';

if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

$user_id = $_SESSION['user_id'];
$employee_code = $_SESSION['employee_code'] ?? '';

$uploadDir = 'uploads/';
if (!file_exists($uploadDir)) {
  mkdir($uploadDir, 0777, true);
}

if (!isset($_GET['id'])) {
  echo "<div class='alert alert-danger'>ไม่พบรายการที่ต้องการแก้ไข</div>";
  exit;
}

$repair_id = intval($_GET['id']);

// ตรวจสอบสิทธิ์การเข้าถึง
$stmt = $conn->prepare("SELECT * FROM repairs WHERE id = ? AND employee_code = ?");
$stmt->bind_param("is", $repair_id, $employee_code);
$stmt->execute();
$result = $stmt->get_result();
$repair = $result->fetch_assoc();

if (!$repair) {
  echo "<div class='alert alert-danger'>ไม่พบหรือไม่มีสิทธิ์แก้ไขรายการนี้</div>";
  exit;
}

$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $requester_name = $_POST['requester_name'] ?? '';
  $department = $_POST['department'] ?? '';
  $item_name = $_POST['item_name'] ?? '';
  $problem_description = $_POST['problem_description'] ?? '';
  $imagePath = $repair['image_path'] ?? '';

  if (!empty($_FILES['image']['name'])) {
    $imageName = preg_replace("/[^a-zA-Z0-9_\.-]/", "", basename($_FILES['image']['name']));
    $imageName = time() . '_' . $imageName;
    $targetPath = $uploadDir . $imageName;

    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
      $imagePath = $targetPath;
    } else {
      $errors[] = "อัปโหลดรูปภาพไม่สำเร็จ";
    }
  }

  if (empty($errors)) {
    $stmt = $conn->prepare("UPDATE repairs SET requester_name=?, department=?, item_name=?, problem_description=?, image_path=? WHERE id=? AND employee_code=?");
    $stmt->bind_param("sssssis", $requester_name, $department, $item_name, $problem_description, $imagePath, $repair_id, $employee_code);

    if ($stmt->execute()) {
      $success = "แก้ไขข้อมูลเรียบร้อยแล้ว";

      // อัปเดตค่าที่แสดงในฟอร์ม
      $repair['requester_name'] = $requester_name;
      $repair['department'] = $department;
      $repair['item_name'] = $item_name;
      $repair['problem_description'] = $problem_description;
      $repair['image_path'] = $imagePath;
    } else {
      $errors[] = "ไม่สามารถบันทึกการแก้ไขได้";
    }
    $stmt->close();
  }
}
?>

<div class="container mt-4">
  <h3 class="mb-4"><i class="bi bi-pencil-square me-2"></i> แก้ไขรายการแจ้งซ่อมของคุณเท่านั้น</h3>

  <?php if (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endforeach; ?>

  <form method="POST" enctype="multipart/form-data">
    <div class="mb-3">
      <label for="requester_name" class="form-label">ชื่อผู้แจ้ง</label>
      <input type="text" class="form-control" id="requester_name" name="requester_name"
        value="<?= htmlspecialchars($repair['requester_name']) ?>" required>
    </div>

    <div class="mb-3">
      <label for="department" class="form-label">แผนก</label>
      <input type="text" class="form-control" id="department" name="department"
        value="<?= htmlspecialchars($repair['department']) ?>" required>
    </div>

    <div class="mb-3">
      <label for="item_name" class="form-label">สิ่งของที่ต้องซ่อม</label>
      <input type="text" class="form-control" id="item_name" name="item_name"
        value="<?= htmlspecialchars($repair['item_name']) ?>" required>
    </div>

    <div class="mb-3">
      <label for="problem_description" class="form-label">รายละเอียดปัญหา</label>
      <textarea class="form-control" id="problem_description" name="problem_description" rows="4"
        required><?= htmlspecialchars($repair['problem_description']) ?></textarea>
    </div>

    <div class="mb-3">
      <label for="image" class="form-label">รูปภาพ (ถ้ามี)</label><br>
      <?php if (!empty($repair['image_path']) && file_exists($repair['image_path'])): ?>
        <div class="mb-2">
          <img src="<?= htmlspecialchars($repair['image_path']) ?>" alt="รูปเดิม" class="img-thumbnail"
            style="max-width: 200px;">
        </div>
      <?php endif; ?>

      <input type="file" class="form-control" id="image" name="image" accept="image/*">
    </div>

    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> บันทึกการเปลี่ยนแปลง</button>
    <a href="repair.php" class="btn btn-secondary">ย้อนกลับ</a>
  </form>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>