<div id="repair-results" class="mt-4"></div>

<script>
  function loadStatusFromAPI(status) {
    const container = document.getElementById('repair-results');
    container.innerHTML = '<div class="text-muted">กำลังโหลดข้อมูล...</div>';

    fetch('api_repairs_by_status.php?status=' + encodeURIComponent(status))
      .then(res => res.json())
      .then(data => {
        if (!data.success || data.repairs.length === 0) {
          container.innerHTML = `<div class="alert alert-warning">ไม่พบรายการสำหรับสถานะ: ${status}</div>`;
          return;
        }

        let html = `
        <h4 class="mb-3">รายการสถานะ: <span class="text-primary">${status}</span></h4>
        <table class="table table-bordered table-hover">
          <thead class="table-secondary">
            <tr>
              <th>#</th>
              <th>ชื่อผู้แจ้ง</th>
              <th>แผนก</th>
              <th>อุปกรณ์</th>
              <th>ปัญหา</th>
              <th>วันที่แจ้ง</th>
              <th>สถานะ</th>
            </tr>
          </thead>
          <tbody>`;

        data.repairs.forEach((row, index) => {
          html += `
          <tr>
            <td>${index + 1}</td>
            <td>${row.requester_name}</td>
            <td>${row.department}</td>
            <td>${row.item_name}</td>
            <td>${row.problem_description}</td>
            <td>${row.request_date}</td>
            <td><span class="badge bg-info">${row.status}</span></td>
          </tr>`;
        });

        html += `</tbody></table>`;
        container.innerHTML = html;
      })
      .catch(err => {
        console.error(err);
        container.innerHTML = '<div class="alert alert-danger">เกิดข้อผิดพลาดในการโหลดข้อมูล</div>';
      });
  }
</script>