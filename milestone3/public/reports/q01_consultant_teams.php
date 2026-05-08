<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$sql = <<<SQL
SELECT c.StaffNo AS ConsultantID,
       c.FName + ' ' + c.LName AS Consultant,
       s.SpecialtyName,
       d.StaffNo AS DoctorID,
       d.FName + ' ' + d.LName AS Doctor,
       d.Position
FROM CONSULTANT c
JOIN SPECIALTY s ON s.SpecialtyID = c.SpecialtyID
LEFT JOIN DOCTOR d ON d.ConsultantStaffNo = c.StaffNo
ORDER BY c.StaffNo, d.Position, d.StaffNo
SQL;

$rows = db()->query($sql)->fetchAll();
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q1 — Consultants and their team doctors</h1>
<table>
  <thead><tr>
    <th>Consultant ID</th><th>Consultant</th><th>Specialty</th>
    <th>Doctor ID</th><th>Doctor</th><th>Position</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['ConsultantID']) ?></td>
      <td><?= h($r['Consultant']) ?></td>
      <td><?= h($r['SpecialtyName']) ?></td>
      <td><?= h($r['DoctorID'] ?? '—') ?></td>
      <td><?= h($r['Doctor'] ?? '— no doctors —') ?></td>
      <td><?= h(position_label($r['Position'] ?? '')) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
