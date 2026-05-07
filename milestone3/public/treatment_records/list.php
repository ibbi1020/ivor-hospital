<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("
  SELECT tr.PatientNo, tr.ComplaintID, tr.TreatmentNo, tr.TreatmentDate,
         tr.TreatmentID, tr.DoctorStaffNo,
         p.FName + ' ' + p.LName AS PatientName,
         c.ComplaintName,
         t.TreatmentDescription,
         d.FName + ' ' + d.LName AS DoctorName
  FROM TREATMENT_RECORD tr
  JOIN PATIENT p   ON p.PatientNo   = tr.PatientNo
  JOIN COMPLAINT c ON c.ComplaintID = tr.ComplaintID
  JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
  JOIN DOCTOR d    ON d.StaffNo     = tr.DoctorStaffNo
  ORDER BY tr.PatientNo, tr.ComplaintID, tr.TreatmentNo")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Treatment Records</h1>
<p><a class="btn" href="new.php">+ New Treatment Record</a></p>
<table>
  <thead><tr><th>Patient</th><th>Complaint</th><th>#</th><th>Date</th><th>Treatment</th><th>Doctor</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['PatientNo']) ?> — <?= h($r['PatientName']) ?></td>
        <td><?= h($r['ComplaintID']) ?> — <?= h($r['ComplaintName']) ?></td>
        <td><?= h($r['TreatmentNo']) ?></td>
        <td><?= h(as_date($r['TreatmentDate'])) ?></td>
        <td><?= h($r['TreatmentDescription']) ?></td>
        <td><?= h($r['DoctorName']) ?></td>
        <td class="actions">
          <a href="edit.php?patient=<?= h($r['PatientNo']) ?>&complaint=<?= h($r['ComplaintID']) ?>&treatment_no=<?= h($r['TreatmentNo']) ?>">Edit</a>
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="patient" value="<?= h($r['PatientNo']) ?>">
            <input type="hidden" name="complaint" value="<?= h($r['ComplaintID']) ?>">
            <input type="hidden" name="treatment_no" value="<?= h($r['TreatmentNo']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
