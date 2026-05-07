<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$sql = <<<SQL
SELECT w.WardName, s.SpecialtyName,
       (SELECT TOP 1 n.FName + ' ' + n.LName FROM NURSE n
          WHERE n.WardName = w.WardName AND n.Position = 'day_sister')   AS DaySister,
       (SELECT TOP 1 n.FName + ' ' + n.LName FROM NURSE n
          WHERE n.WardName = w.WardName AND n.Position = 'night_sister') AS NightSister,
       cu.CareUnitNo,
       hn.FName + ' ' + hn.LName AS HeadStaffNurse
FROM WARD w
JOIN SPECIALTY s ON s.SpecialtyID = w.SpecialtyID
LEFT JOIN CARE_UNIT cu ON cu.WardName = w.WardName
LEFT JOIN NURSE hn ON hn.StaffNo = cu.HeadNurseStaffNo
ORDER BY w.WardName, cu.CareUnitNo
SQL;

$rows = db()->query($sql)->fetchAll();
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q2 — Wards with sisters, care units, head nurses</h1>
<table>
  <thead><tr>
    <th>Ward</th><th>Specialty</th><th>Day Sister</th><th>Night Sister</th>
    <th>Care Unit</th><th>Head Staff Nurse</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['WardName']) ?></td>
      <td><?= h($r['SpecialtyName']) ?></td>
      <td><?= h($r['DaySister'] ?? '—') ?></td>
      <td><?= h($r['NightSister'] ?? '—') ?></td>
      <td><?= h($r['CareUnitNo'] ?? '—') ?></td>
      <td><?= h($r['HeadStaffNurse'] ?? '—') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
