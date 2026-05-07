<?php
$patients   = fetch_options("SELECT PatientNo, FName + ' ' + LName AS L FROM PATIENT ORDER BY PatientNo");
$pat_opts   = array_map(fn($r) => [$r['PatientNo'], $r['PatientNo'].' — '.$r['L']], $patients);
$complaints = fetch_options("SELECT ComplaintID, ComplaintName FROM COMPLAINT ORDER BY ComplaintID");
$comp_opts  = array_map(fn($r) => [$r['ComplaintID'], $r['ComplaintID'].' — '.$r['ComplaintName']], $complaints);
?>
<form method="post">
  <label>Patient
    <?= select_field('PatientNo', $pat_opts, $row['PatientNo'] ?? null) ?>
    <?php if (!empty($errors['PatientNo'])): ?><span class="error"><?= h($errors['PatientNo']) ?></span><?php endif ?>
  </label>
  <label>Complaint
    <?= select_field('ComplaintID', $comp_opts, $row['ComplaintID'] ?? null) ?>
    <?php if (!empty($errors['ComplaintID'])): ?><span class="error"><?= h($errors['ComplaintID']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
