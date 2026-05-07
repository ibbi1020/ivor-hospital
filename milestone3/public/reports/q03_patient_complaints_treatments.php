<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$sql = <<<SQL
SELECT p.PatientNo, p.FName + ' ' + p.LName AS Patient,
       c.ComplaintName,
       t.TreatmentDescription,
       tr.TreatmentDate,
       d.FName + ' ' + d.LName AS Doctor
FROM PATIENT p
JOIN PATIENT_COMPLAINT pc ON pc.PatientNo = p.PatientNo
JOIN COMPLAINT c          ON c.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT_RECORD tr ON tr.PatientNo = pc.PatientNo AND tr.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT t     ON t.TreatmentID = tr.TreatmentID
LEFT JOIN DOCTOR d        ON d.StaffNo = tr.DoctorStaffNo
ORDER BY p.PatientNo, c.ComplaintID, tr.TreatmentNo
SQL;

$rows = db()->query($sql)->fetchAll();
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q3 — Patients with complaints and treatments</h1>
<table>
  <thead><tr><th>Patient No</th><th>Patient</th><th>Complaint</th><th>Treatment</th><th>Date</th><th>Doctor</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['PatientNo']) ?></td>
      <td><?= h($r['Patient']) ?></td>
      <td><?= h($r['ComplaintName']) ?></td>
      <td><?= h($r['TreatmentDescription'] ?? '—') ?></td>
      <td><?= h(as_date($r['TreatmentDate']) ?? '—') ?></td>
      <td><?= h($r['Doctor'] ?? '—') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
