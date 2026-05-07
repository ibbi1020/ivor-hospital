<?php
$cons = fetch_options("SELECT StaffNo, FName + ' ' + LName AS L FROM CONSULTANT ORDER BY StaffNo");
$cons_opts = array_map(fn($r) => [$r['StaffNo'], $r['StaffNo'].' — '.$r['L']], $cons);
$docs = fetch_options("SELECT StaffNo, FName + ' ' + LName AS L FROM DOCTOR ORDER BY StaffNo");
$doc_opts = array_map(fn($r) => [$r['StaffNo'], $r['StaffNo'].' — '.$r['L']], $docs);
$grade_opts = [['A','A'],['B','B'],['C','C'],['D','D'],['F','F']];
?>
<form method="post">
  <label>Consultant
    <?php if ($action === 'edit'): ?>
      <input type="text" value="<?= h($row['ConsultantStaffNo']) ?>" readonly>
      <input type="hidden" name="ConsultantStaffNo" value="<?= h($row['ConsultantStaffNo']) ?>">
    <?php else: ?>
      <?= select_field('ConsultantStaffNo', $cons_opts, $row['ConsultantStaffNo'] ?? null) ?>
    <?php endif ?>
    <?php if (!empty($errors['ConsultantStaffNo'])): ?><span class="error"><?= h($errors['ConsultantStaffNo']) ?></span><?php endif ?>
  </label>
  <label>Doctor
    <?php if ($action === 'edit'): ?>
      <input type="text" value="<?= h($row['DoctorStaffNo']) ?>" readonly>
      <input type="hidden" name="DoctorStaffNo" value="<?= h($row['DoctorStaffNo']) ?>">
    <?php else: ?>
      <?= select_field('DoctorStaffNo', $doc_opts, $row['DoctorStaffNo'] ?? null) ?>
    <?php endif ?>
    <?php if (!empty($errors['DoctorStaffNo'])): ?><span class="error"><?= h($errors['DoctorStaffNo']) ?></span><?php endif ?>
  </label>
  <label>Review Date
    <?php if ($action === 'edit'): ?>
      <input type="text" value="<?= h(as_date($row['ReviewDate'])) ?>" readonly>
      <input type="hidden" name="ReviewDate" value="<?= h(as_date($row['ReviewDate'])) ?>">
    <?php else: ?>
      <input type="date" name="ReviewDate" value="<?= h(as_date($row['ReviewDate'] ?? null) ?? '') ?>" required>
    <?php endif ?>
    <?php if (!empty($errors['ReviewDate'])): ?><span class="error"><?= h($errors['ReviewDate']) ?></span><?php endif ?>
  </label>
  <label>Grade
    <?= select_field('Grade', $grade_opts, $row['Grade'] ?? null) ?>
    <?php if (!empty($errors['Grade'])): ?><span class="error"><?= h($errors['Grade']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
