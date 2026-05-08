<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$sql = <<<SQL
SELECT c.ComplaintName,
       t.TreatmentDescription,
       d.StaffNo AS DoctorID,
       d.FName + ' ' + d.LName AS Doctor,
       pe.FromDate, pe.ToDate, pe.Position AS PrevPosition, pe.Establishment
FROM TREATMENT_RECORD tr
JOIN COMPLAINT c ON c.ComplaintID = tr.ComplaintID
JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
JOIN DOCTOR d    ON d.StaffNo     = tr.DoctorStaffNo
LEFT JOIN DOCTOR_PREV_EXPERIENCE pe ON pe.StaffNo = d.StaffNo
ORDER BY c.ComplaintID, t.TreatmentID, d.StaffNo, pe.FromDate
SQL;

$rows = db()->query($sql)->fetchAll();
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q6 — Complaints + treatments + treating doctor's experience history</h1>
<table>
  <thead><tr><th>Complaint</th><th>Treatment</th><th>Doctor</th><th>From</th><th>To</th><th>Prev Position</th><th>Establishment</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['ComplaintName']) ?></td>
      <td><?= h($r['TreatmentDescription']) ?></td>
      <td><?= h($r['DoctorID']) ?> — <?= h($r['Doctor']) ?></td>
      <td><?= h(as_date($r['FromDate']) ?? '—') ?></td>
      <td><?= h(as_date($r['ToDate']) ?? '—') ?></td>
      <td><?= h($r['PrevPosition'] ? position_label($r['PrevPosition']) : '—') ?></td>
      <td><?= h($r['Establishment'] ?? '—') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
