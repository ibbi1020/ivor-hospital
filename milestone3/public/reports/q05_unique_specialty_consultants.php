<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$sql = <<<SQL
SELECT c.StaffNo, c.FName + ' ' + c.LName AS Consultant, s.SpecialtyName
FROM CONSULTANT c
JOIN SPECIALTY s ON s.SpecialtyID = c.SpecialtyID
WHERE c.SpecialtyID IN (
    SELECT SpecialtyID FROM CONSULTANT GROUP BY SpecialtyID HAVING COUNT(*) = 1
)
ORDER BY s.SpecialtyName
SQL;

$rows = db()->query($sql)->fetchAll();
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q5 — Consultants with a unique specialty</h1>
<table>
  <thead><tr><th>Staff No</th><th>Consultant</th><th>Specialty</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['StaffNo']) ?></td>
      <td><?= h($r['Consultant']) ?></td>
      <td><?= h($r['SpecialtyName']) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
