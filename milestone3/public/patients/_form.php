<?php
$wards = fetch_options("SELECT WardName FROM WARD ORDER BY WardName");
$ward_opts = array_map(fn($r) => [$r['WardName'], $r['WardName']], $wards);
$cus = fetch_options("SELECT CareUnitNo, WardName FROM CARE_UNIT ORDER BY CareUnitNo");
$cu_opts = array_map(fn($r) => [$r['CareUnitNo'], '#'.$r['CareUnitNo'].' — '.$r['WardName']], $cus);
$beds = fetch_options("SELECT BedNo, WardName FROM BED ORDER BY BedNo");
$bed_opts = array_map(fn($r) => [$r['BedNo'], $r['BedNo'].' — '.$r['WardName']], $beds);
$doctors = fetch_options("SELECT StaffNo, FName, LName, Position FROM DOCTOR ORDER BY StaffNo");
$doc_opts = array_map(fn($r) => [$r['StaffNo'], $r['StaffNo'].' — '.$r['FName'].' '.$r['LName'].' ('.position_label($r['Position']).')'], $doctors);
$today = date('Y-m-d');
?>
<form method="post">
  <label>Patient No
    <input type="number" name="PatientNo" value="<?= h($row['PatientNo'] ?? '') ?>" <?= $action === 'edit' ? 'readonly' : '' ?> required>
    <?php if (!empty($errors['PatientNo'])): ?><span class="error"><?= h($errors['PatientNo']) ?></span><?php endif ?>
  </label>
  <label>First Name
    <input type="text" name="FName" maxlength="50" value="<?= h($row['FName'] ?? '') ?>" required>
    <?php if (!empty($errors['FName'])): ?><span class="error"><?= h($errors['FName']) ?></span><?php endif ?>
  </label>
  <label>Last Name
    <input type="text" name="LName" maxlength="50" value="<?= h($row['LName'] ?? '') ?>" required>
    <?php if (!empty($errors['LName'])): ?><span class="error"><?= h($errors['LName']) ?></span><?php endif ?>
  </label>
  <label>Date of Birth
    <input type="date" name="DOB" value="<?= h(as_date($row['DOB'] ?? null) ?? '') ?>" max="<?= h($today) ?>" required>
    <?php if (!empty($errors['DOB'])): ?><span class="error"><?= h($errors['DOB']) ?></span><?php endif ?>
  </label>
  <label>Address
    <input type="text" name="Address" maxlength="200" value="<?= h($row['Address'] ?? '') ?>" required>
    <?php if (!empty($errors['Address'])): ?><span class="error"><?= h($errors['Address']) ?></span><?php endif ?>
  </label>
  <label>Ward
    <?= select_field('WardName', $ward_opts, $row['WardName'] ?? null) ?>
    <?php if (!empty($errors['WardName'])): ?><span class="error"><?= h($errors['WardName']) ?></span><?php endif ?>
  </label>
  <label>Care Unit
    <?= select_field('CareUnitNo', $cu_opts, $row['CareUnitNo'] ?? null) ?>
    <?php if (!empty($errors['CareUnitNo'])): ?><span class="error"><?= h($errors['CareUnitNo']) ?></span><?php endif ?>
  </label>
  <label>Bed
    <?= select_field('BedNo', $bed_opts, $row['BedNo'] ?? null, true) ?>
    <?php if (!empty($errors['BedNo'])): ?><span class="error"><?= h($errors['BedNo']) ?></span><?php endif ?>
  </label>
  <label>Doctor
    <?= select_field('DoctorStaffNo', $doc_opts, $row['DoctorStaffNo'] ?? null) ?>
    <?php if (!empty($errors['DoctorStaffNo'])): ?><span class="error"><?= h($errors['DoctorStaffNo']) ?></span><?php endif ?>
  </label>
  <label>Date Admitted
    <input type="date" name="DateAdmitted" value="<?= h(as_date($row['DateAdmitted'] ?? null) ?? '') ?>" max="<?= h($today) ?>">
    <?php if (!empty($errors['DateAdmitted'])): ?><span class="error"><?= h($errors['DateAdmitted']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
