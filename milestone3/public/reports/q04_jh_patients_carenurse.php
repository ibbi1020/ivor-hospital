<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$sql = <<<SQL
SELECT d.StaffNo AS DoctorID, d.FName + ' ' + d.LName AS JuniorHouseman,
       p.PatientNo, p.FName + ' ' + p.LName AS Patient,
       p.WardName, p.CareUnitNo,
       hn.FName + ' ' + hn.LName AS HeadStaffNurse
FROM DOCTOR d
JOIN PATIENT p ON p.DoctorStaffNo = d.StaffNo
JOIN CARE_UNIT cu ON cu.CareUnitNo = p.CareUnitNo
LEFT JOIN NURSE hn ON hn.StaffNo = cu.HeadNurseStaffNo
WHERE d.Position = 'jh'
ORDER BY d.StaffNo, p.PatientNo
SQL;

$rows = db()->query($sql)->fetchAll();
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q4 — Junior housemen + their patients + care-unit head nurse</h1>
<table>
  <thead><tr><th>Doctor ID</th><th>Junior Houseman</th><th>Patient No</th><th>Patient</th><th>Ward</th><th>Care Unit</th><th>Head Staff Nurse</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['DoctorID']) ?></td>
      <td><?= h($r['JuniorHouseman']) ?></td>
      <td><?= h($r['PatientNo']) ?></td>
      <td><?= h($r['Patient']) ?></td>
      <td><?= h($r['WardName']) ?></td>
      <td><?= h($r['CareUnitNo']) ?></td>
      <td><?= h($r['HeadStaffNurse'] ?? '—') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
