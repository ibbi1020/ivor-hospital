<?php
$wards = fetch_options("SELECT WardName FROM WARD ORDER BY WardName");
$ward_opts = array_map(fn($r) => [$r['WardName'], $r['WardName']], $wards);
$nurses = fetch_options("SELECT StaffNo, FName, LName, Position FROM NURSE ORDER BY StaffNo");
$nurse_opts = array_map(fn($r) => [$r['StaffNo'], $r['StaffNo'].' — '.$r['FName'].' '.$r['LName'].' ('.position_label($r['Position']).')'], $nurses);
?>
<form method="post">
  <label>Care Unit No
    <input type="number" name="CareUnitNo" value="<?= h($row['CareUnitNo'] ?? '') ?>" <?= $action === 'edit' ? 'readonly' : '' ?> required>
    <?php if (!empty($errors['CareUnitNo'])): ?><span class="error"><?= h($errors['CareUnitNo']) ?></span><?php endif ?>
  </label>
  <label>Ward
    <?= select_field('WardName', $ward_opts, $row['WardName'] ?? null) ?>
    <?php if (!empty($errors['WardName'])): ?><span class="error"><?= h($errors['WardName']) ?></span><?php endif ?>
  </label>
  <label>Head Nurse (Staff No)
    <?= select_field('HeadNurseStaffNo', $nurse_opts, $row['HeadNurseStaffNo'] ?? null, true) ?>
    <?php if (!empty($errors['HeadNurseStaffNo'])): ?><span class="error"><?= h($errors['HeadNurseStaffNo']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
