<?php
session_start();
include 'style.php';
include 'nav.php';
require 'db.php';


if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

$username = $_SESSION['employee_code'] ?? 'User';
?>

<!DOCTYPE html>
<html lang="th">

<head>
  <meta charset="UTF-8" />
  <title>ระบบแจ้งซ่อม</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet" />

  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />

  <style>
    body,
    html {
      height: 100%;
      margin: 0;
      background-color: #f8f9fa;
    }

    .sidebar {
      height: 100vh;
      background-color: #343a40;
      color: white;
      padding-top: 1rem;
      width: 240px;
      flex-shrink: 0;
      overflow-y: auto;
    }

    .sidebar a {
      color: white;
      display: block;
      padding: 12px 24px;
      text-decoration: none;
      cursor: pointer;
      font-weight: 500;
      transition: background-color 0.3s ease;
    }

    .sidebar a:hover,
    .sidebar a.active {
      background-color: #495057;
      text-decoration: none;
    }

    .main-content {
      overflow-y: auto;
      height: 100vh;
      padding: 2rem 2.5rem;
      flex-grow: 1;
    }

    /* Card cursor */
    #statusCards .card {
      cursor: pointer;
      transition: transform 0.2s ease;
    }

    #statusCards .card:hover {
      transform: scale(1.05);
    }

    /* Table inside card */
    .table-responsive {
      max-height: 60vh;
      overflow-y: auto;
    }

    /* For long text in table cells */
    td {
      word-wrap: break-word;
      max-width: 200px;
      vertical-align: middle;
    }

    /* Button spacing in table */
    .table .btn {
      margin-right: 4px;
    }
  </style>
</head>

<body>
  <div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar">
      <h5 class="text-center mb-4 text-warning">
        <i class="bi bi-person-circle me-2"></i>
        <?= htmlspecialchars($username) ?>
      </h5>

      <a href="home.php" class="text-warning text-decoration-none mb-2" onclick="showSection(event, 'dashboardSection')"
        id="link-dashboard">
        <i class="bi bi-house-door-fill me-2"></i> หน้าหลัก
      </a>

      <a href="#" class="text-warning text-decoration-none mb-2" onclick="showSection(event, 'formSection')"
        id="link-form">
        <i class="bi bi-tools me-2"></i> แจ้งซ่อม
      </a>

      <a href="#" class="text-warning text-decoration-none mb-2" onclick="showSection(event, 'listSection')"
        id="link-list">
        <i class="bi bi-card-list me-2"></i> รายการแจ้งซ่อม
      </a>

      <a href="logout.php" class="text-danger text-decoration-none fw-semibold mt-4 d-block">
        <i class="bi bi-box-arrow-right me-2"></i> ออกจากระบบ
      </a>
    </div>

    <!-- Main Content -->
    <main class="main-content w-100">
      <?php if (isset($_GET['success'])): ?>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
          Swal.fire({
            icon: 'success',
            title: 'บันทึกสำเร็จ',
            showConfirmButton: false,
            timer: 1500
          });
        </script>
      <?php endif; ?>

      <!-- Dashboard Section -->
      <section id="dashboardSection">
        <h1 class="mb-3"><i class="bi bi-arrow-down-right-square-fill me-2"></i>ระบบแจ้งซ่อม</h1>
        <p class="lead mb-4">สวัสดีครับ <?= htmlspecialchars($username) ?>, ยินดีต้อนรับสู่ระบบแจ้งซ่อม</p>
        <p>สถานะการแจ้งซ่อมของคุณ</p>

        <div id="statusCards" class="d-flex gap-3 flex-wrap mb-4">
          กำลังโหลดข้อมูล...
        </div>

        <div id="filteredList"></div>
      </section>

      <!-- Form Repair Section -->
      <section id="formSection" style="display: none;">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="bi bi-tools me-2"></i> แจ้งซ่อมใหม่</h4>
          </div>
          <div class="card-body p-4">
            <?php include 'form_repair.php'; ?>
          </div>
        </div>
      </section>

      <!-- User Repair List Section -->
      <section id="listSection" style="display: none;">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-success text-white d-flex align-items-center justify-content-between">
            <h4 class="mb-0"><i class="bi bi-card-list me-2"></i> รายการแจ้งซ่อม</h4>
          </div>
          <div class="card-body p-3">
            <div class="table-responsive">
              <div id="listContent">กำลังโหลดรายการแจ้งซ่อม...</div>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <!-- Bootstrap JS Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <script>
    function showSection(event, section) {
      event.preventDefault();

      const sections = ['dashboardSection', 'formSection', 'listSection'];
      sections.forEach(id => {
        document.getElementById(id).style.display = (id === section) ? 'block' : 'none';
      });

      document.querySelectorAll('.sidebar a').forEach(link => link.classList.remove('active'));
      if (event.currentTarget.id) event.currentTarget.classList.add('active');

      if (section === 'dashboardSection') {
        loadStatusSummary();
        document.getElementById('filteredList').innerHTML = '';
      }
      if (section === 'listSection') {
        loadUserRepairs();
      }
    }

    function loadStatusSummary() {
      const container = document.getElementById('statusCards');
      const filteredList = document.getElementById('filteredList');
      filteredList.innerHTML = '';
      container.innerHTML = 'กำลังโหลดข้อมูล...';

      fetch('api_status_count.php')
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            const statusClass = {
              'รอดำเนินการ': 'secondary',
              'กำลังดำเนินการ': 'warning',
              'เสร็จสิ้น': 'success'
            };

            let html = '';
            for (const [status, count] of Object.entries(data.counts)) {
              const cardClass = statusClass[status] || 'dark';
              html += `
                <div class="card text-white bg-${cardClass}" style="min-width: 12rem;" onclick="filterByStatus('${status}')">
                  <div class="card-body text-center">
                    <h5 class="card-title">${status}</h5>
                    <p class="card-text fs-3 fw-bold">${count} รายการ</p>
                  </div>
                </div>`;
            }
            container.innerHTML = html;
          } else {
            container.innerHTML = '<p class="text-danger">ไม่สามารถโหลดข้อมูลได้</p>';
          }
        })
        .catch(() => {
          container.innerHTML = '<p class="text-danger">เกิดข้อผิดพลาดในการเชื่อมต่อ</p>';
        });
    }

    function filterByStatus(status) {
      const filteredList = document.getElementById('filteredList');
      filteredList.innerHTML = `<p>กำลังโหลดรายการสถานะ "${status}"...</p>`;

      fetch('api_repairs_by_status.php?status=' + encodeURIComponent(status))
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            if (data.repairs.length === 0) {
              filteredList.innerHTML = `<p>ไม่พบรายการซ่อมสถานะ "${status}"</p>`;
              return;
            }

            let html = `<h4>รายการซ่อมสถานะ: ${status}</h4>`;
            html += `<div class="table-responsive"><table class="table table-bordered table-striped table-hover align-middle text-center">`;
            html += `<thead><tr>
              <th>ID</th>
              <th>ชื่อผู้แจ้ง</th>
              <th>แผนก</th>
              <th>สิ่งของ</th>
              <th>รายละเอียดปัญหา</th>
              <th>รูปภาพ</th>
              <th>สถานะ</th>
              <th>วันที่แจ้ง</th>
            </tr></thead><tbody>`;

            data.repairs.forEach(row => {
              html += `<tr>
                <td>${row.id}</td>
                <td>${escapeHtml(row.requester_name)}</td>
                <td>${escapeHtml(row.department)}</td>
                <td>${escapeHtml(row.item_name)}</td>
                <td style="max-width:250px; white-space:normal;">${escapeHtml(row.problem_description)}</td>
                <td>${row.image_path ? `<img src="${row.image_path}" style="max-width:100px; max-height:100px; 
                object-fit:contain; border: 2px solid #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">` : '-'}</td>
                <td>${escapeHtml(row.status)}</td>
                <td>${escapeHtml(row.request_date)}</td>
              </tr>`;
            });

            html += '</tbody></table></div>';
            filteredList.innerHTML = html;
          } else {
            filteredList.innerHTML = '<p class="text-danger">ไม่สามารถโหลดข้อมูลได้</p>';
          }
        })
        .catch(() => {
          filteredList.innerHTML = '<p class="text-danger">เกิดข้อผิดพลาดในการเชื่อมต่อ</p>';
        });
    }

    function loadUserRepairs() {
      const listContent = document.getElementById('listContent');
      listContent.innerHTML = '<p>กำลังโหลดรายการแจ้งซ่อมของคุณ...</p>';

      fetch('repair_list_user.php')
        .then(res => res.text())
        .then(html => {
          listContent.innerHTML = html;
        })
        .catch(() => {
          listContent.innerHTML = '<p class="text-danger">โหลดรายการแจ้งซ่อมของคุณไม่สำเร็จ</p>';
        });
    }
    function deleteRepair(id) {
      Swal.fire({
        title: 'ยืนยันการลบ?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'ลบ',
        cancelButtonText: 'ยกเลิก'
      }).then((result) => {
        if (result.isConfirmed) {
          fetch('delete_repair.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(id)
          })
            .then(res => res.json())
            .then(data => {
              if (data.success) {
                Swal.fire('ลบเรียบร้อย', '', 'success');
                loadUserRepairs();  // โหลดรายการใหม่หลังลบเสร็จ
              } else {
                Swal.fire('ลบไม่สำเร็จ', data.message || 'เกิดข้อผิดพลาด', 'error');
              }
            })
            .catch(() => {
              Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้', 'error');
            });
        }
      });
    }

    function escapeHtml(text) {
      if (!text) return '';
      return text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
    }

    window.onload = () => {
      document.getElementById('link-dashboard').classList.add('active');
      loadStatusSummary();
    };
  </script>
</body>

<?php include 'footer.php' ?>

</html>