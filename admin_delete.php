<!-- ฟอร์มลบแยกจากตาราง -->
<form id="deleteForm" method="post" onsubmit="return confirm('คุณแน่ใจหรือไม่ว่าต้องการลบรายการที่เลือก?');"
  aria-label="ฟอร์มลบรายการแจ้งซ่อม">
  <button type="submit" name="delete_selected" class="btn btn-danger btn-sm mb-2">ลบรายการที่เลือก</button>
  <input type="hidden" name="selected_ids" id="selectedIdsInput" />
</form>

<div class="table-responsive">
  <table class="table table-bordered table-hover align-middle">
    <thead class="table-primary text-center">
      <tr>
        <th style="width:3%">
          <input type="checkbox" id="select-all" aria-label="เลือกทั้งหมด" />
        </th>
        <th style="width:3%">#</th>
        <th>ชื่อผู้แจ้ง</th>
        <th>แผนก</th>
        <th>อุปกรณ์</th>
        <th>อาการ</th>
        <th>สถานะ</th>
        <th>วันที่แจ้ง</th>
        <th style="width:10%">จัดการ</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($result && $result->num_rows > 0): ?>
        <?php $i = 1; ?>
        <?php while ($row = $result->fetch_assoc()): ?>
          <form method="post" onsubmit="return confirm('คุณแน่ใจหรือไม่ว่าต้องการบันทึกการแก้ไขรายการนี้?');"
            aria-label="ฟอร์มแก้ไขรายการแจ้งซ่อม">
            <tr>
              <td class="text-center align-middle">
                <input type="checkbox" class="select-item" value="<?= $row['id'] ?>"
                  aria-label="เลือกรายการที่ <?= $i ?>" />
              </td>
              <td class="align-middle"><?= $i++ ?></td>
              <td><input type="text" name="requester_name" class="form-control form-control-sm"
                  value="<?= htmlspecialchars($row['requester_name']) ?>" required /></td>
              <td><input type="text" name="department" class="form-control form-control-sm"
                  value="<?= htmlspecialchars($row['department']) ?>" required /></td>
              <td><input type="text" name="item_name" class="form-control form-control-sm"
                  value="<?= htmlspecialchars($row['item_name']) ?>" required /></td>
              <td><textarea name="problem_description" rows="2" class="form-control form-control-sm"
                  required><?= htmlspecialchars($row['problem_description']) ?></textarea></td>
              <td>
                <select name="status" class="form-select form-select-sm" required>
                  <?php
                  $statuses = ['รอดำเนินการ', 'กำลังดำเนินการ', 'เสร็จสิ้น'];
                  foreach ($statuses as $statusOption) {
                    $selected = ($row['status'] === $statusOption) ? 'selected' : '';
                    echo "<option value=\"$statusOption\" $selected>$statusOption</option>";
                  }
                  ?>
                </select>
              </td>
              <td class="align-middle"><?= date('d/m/Y H:i', strtotime($row['request_date'])) ?></td>
              <td class="align-middle text-center">
                <input type="hidden" name="id" value="<?= $row['id'] ?>" />
                <button type="submit" name="update" class="btn btn-success btn-sm">บันทึก</button>
              </td>
            </tr>
          </form>
        <?php endwhile; ?>
      <?php else: ?>
        <tr>
          <td colspan="9" class="text-center">ไม่พบข้อมูล</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
  document.getElementById('select-all').addEventListener('change', function () {
    let checked = this.checked;
    document.querySelectorAll('.select-item').forEach(cb => cb.checked = checked);
  });

  document.getElementById('deleteForm').addEventListener('submit', function (e) {
    const selected = Array.from(document.querySelectorAll('.select-item:checked')).map(cb => cb.value);
    if (selected.length === 0) {
      alert('กรุณาเลือกอย่างน้อย 1 รายการเพื่อลบ');
      e.preventDefault();
      return false;
    }
    // กำหนดค่าลง input แอบซ่อนในฟอร์มลบ
    document.getElementById('selectedIdsInput').value = selected.join(',');
  });
</script>