<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$sql = <<<SQL
SELECT Position, COUNT(*) AS PositionCount
FROM (
    SELECT Position FROM DOCTOR
    UNION ALL
    SELECT Position FROM NURSE
    UNION ALL
    SELECT 'consultant' AS Position FROM CONSULTANT
) staff
GROUP BY Position
ORDER BY PositionCount DESC, Position
SQL;

$rows = db()->query($sql)->fetchAll();
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q12 — Staff positions and counts</h1>
<table>
  <thead><tr><th>Position</th><th>Count</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= h(position_label($r['Position'])) ?></td><td><?= h($r['PositionCount']) ?></td></tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
