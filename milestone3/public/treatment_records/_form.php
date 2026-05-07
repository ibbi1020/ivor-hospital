<?php
$patients   = fetch_options("SELECT PatientNo, FName + ' ' + LName AS L FROM PATIENT ORDER BY PatientNo");
$pat_opts   = array_map(fn($r) => [$r['PatientNo'], $r['PatientNo'].' — '.$r['L']], $patients);
$complaints = fetch_options("SELECT ComplaintID, ComplaintName FROM COMPLAINT ORDER BY ComplaintID");
$comp_opts  = array_map(fn($r) => [$r['ComplaintID'], $r['ComplaintID'].' — '.$r['ComplaintName']], $complaints);
$treatments = fetch_options("SELECT TreatmentID, TreatmentDescription FROM TREATMENT ORDER BY TreatmentID");
$tr_opts    = array_map(fn($r) => [$r['TreatmentID'], $r['TreatmentID'].' — '.$r['TreatmentDescription']], $treatments);
$doctors    = fetch_options("SELECT StaffNo, FName + ' ' + LName AS L FROM DOCTOR ORDER BY StaffNo");
$doc_opts   = array_map(fn($r) => [$r['StaffNo'], $r['StaffNo'].' — '.$r['L']], $doctors);
?>
<form method="post">
  <label>Patient
    <?php if ($action === 'edit'): ?>
      <input type="text" value="<?= h($row['PatientNo']) ?>" readonly>
      <input type="hidden" name="PatientNo" value="<?= h($row['PatientNo']) ?>">
    <?php else: ?>
      <?= select_field('PatientNo', $pat_opts, $row['PatientNo'] ?? null) ?>
    <?php endif ?>
    <?php if (!empty($errors['PatientNo'])): ?><span class="error"><?= h($errors['PatientNo']) ?></span><?php endif ?>
  </label>
  <label>Complaint
    <?php if ($action === 'edit'): ?>
      <input type="text" value="<?= h($row['ComplaintID']) ?>" readonly>
      <input type="hidden" name="ComplaintID" value="<?= h($row['ComplaintID']) ?>">
    <?php else: ?>
      <?= select_field('ComplaintID', $comp_opts, $row['ComplaintID'] ?? null) ?>
    <?php endif ?>
    <?php if (!empty($errors['ComplaintID'])): ?><span class="error"><?= h($errors['ComplaintID']) ?></span><?php endif ?>
  </label>
  <?php if ($action === 'edit'): ?>
    <label>Treatment No
      <input type="text" value="<?= h($row['TreatmentNo']) ?>" readonly>
      <input type="hidden" name="TreatmentNo" value="<?= h($row['TreatmentNo']) ?>">
    </label>
  <?php else: ?>
    <p><em>TreatmentNo is auto-computed as MAX+1 for the chosen (Patient, Complaint).</em></p>
  <?php endif ?>
  <label>Treatment Date
    <input type="date" name="TreatmentDate" value="<?= h(as_date($row['TreatmentDate'] ?? null) ?? '') ?>" required>
    <?php if (!empty($errors['TreatmentDate'])): ?><span class="error"><?= h($errors['TreatmentDate']) ?></span><?php endif ?>
  </label>
  <label>Treatment
    <?= select_field('TreatmentID', $tr_opts, $row['TreatmentID'] ?? null) ?>
    <?php if (!empty($errors['TreatmentID'])): ?><span class="error"><?= h($errors['TreatmentID']) ?></span><?php endif ?>
  </label>
  <label>Doctor
    <?= select_field('DoctorStaffNo', $doc_opts, $row['DoctorStaffNo'] ?? null) ?>
    <?php if (!empty($errors['DoctorStaffNo'])): ?><span class="error"><?= h($errors['DoctorStaffNo']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
