<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$sql = <<<SQL
SELECT c.ComplaintName,
       t.TreatmentDescription,
       p.PatientNo,
       p.FName + ' ' + p.LName AS Patient,
       tr.TreatmentDate
FROM TREATMENT_RECORD tr
JOIN PATIENT p   ON p.PatientNo = tr.PatientNo
JOIN COMPLAINT c ON c.ComplaintID = tr.ComplaintID
JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
ORDER BY c.ComplaintID, t.TreatmentID, p.PatientNo
SQL;

$rows = db()->query($sql)->fetchAll();
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q8 — Patients grouped by treatment within complaint</h1>
<table>
  <thead><tr><th>Complaint</th><th>Treatment</th><th>Patient No</th><th>Patient</th><th>Date</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['ComplaintName']) ?></td>
      <td><?= h($r['TreatmentDescription']) ?></td>
      <td><?= h($r['PatientNo']) ?></td>
      <td><?= h($r['Patient']) ?></td>
      <td><?= h(as_date($r['TreatmentDate'])) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
