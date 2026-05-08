<?php
$wards = fetch_options("SELECT WardName FROM WARD ORDER BY WardName");
$ward_opts = array_map(fn($r) => [$r['WardName'], $r['WardName']], $wards);
$cus = fetch_options("SELECT CareUnitNo, WardName FROM CARE_UNIT ORDER BY CareUnitNo");
$cu_opts = array_map(fn($r) => [$r['CareUnitNo'], '#'.$r['CareUnitNo'].' — '.$r['WardName']], $cus);
$pos_opts = [['day_sister','Day Sister'],['night_sister','Night Sister'],['staff_nurse','Staff Nurse'],['non_registered','Non-Registered Nurse']];
?>
<form method="post">
  <label>Staff No
    <input type="number" name="StaffNo" value="<?= h($row['StaffNo'] ?? '') ?>" <?= $action === 'edit' ? 'readonly' : '' ?> required>
    <?php if (!empty($errors['StaffNo'])): ?><span class="error"><?= h($errors['StaffNo']) ?></span><?php endif ?>
  </label>
  <label>First Name
    <input type="text" name="FName" maxlength="50" value="<?= h($row['FName'] ?? '') ?>" required>
    <?php if (!empty($errors['FName'])): ?><span class="error"><?= h($errors['FName']) ?></span><?php endif ?>
  </label>
  <label>Last Name
    <input type="text" name="LName" maxlength="50" value="<?= h($row['LName'] ?? '') ?>" required>
    <?php if (!empty($errors['LName'])): ?><span class="error"><?= h($errors['LName']) ?></span><?php endif ?>
  </label>
  <label>Position
    <?= select_field('Position', $pos_opts, $row['Position'] ?? null) ?>
    <?php if (!empty($errors['Position'])): ?><span class="error"><?= h($errors['Position']) ?></span><?php endif ?>
  </label>
  <label>Ward
    <?= select_field('WardName', $ward_opts, $row['WardName'] ?? null) ?>
    <?php if (!empty($errors['WardName'])): ?><span class="error"><?= h($errors['WardName']) ?></span><?php endif ?>
  </label>
  <label>Care Unit
    <?= select_field('CareUnitNo', $cu_opts, $row['CareUnitNo'] ?? null) ?>
    <?php if (!empty($errors['CareUnitNo'])): ?><span class="error"><?= h($errors['CareUnitNo']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
