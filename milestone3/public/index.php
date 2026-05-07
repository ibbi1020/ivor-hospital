<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
$counts = db()->query("
  SELECT 'patients' AS k, COUNT(*) AS v FROM PATIENT
  UNION ALL SELECT 'doctors',           COUNT(*) FROM DOCTOR
  UNION ALL SELECT 'nurses',            COUNT(*) FROM NURSE
  UNION ALL SELECT 'consultants',       COUNT(*) FROM CONSULTANT
  UNION ALL SELECT 'wards',             COUNT(*) FROM WARD
  UNION ALL SELECT 'treatment records', COUNT(*) FROM TREATMENT_RECORD
")->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h1>Dashboard</h1>
<p>IVOR Paine Memorial Hospital — Database Lab Project (CS204).</p>
<table>
  <thead><tr><th>Entity</th><th>Rows</th></tr></thead>
  <tbody>
  <?php foreach ($counts as $r): ?>
    <tr><td><?= h($r['k']) ?></td><td><?= h($r['v']) ?></td></tr>
  <?php endforeach ?>
  </tbody>
</table>

<h2>Quick links</h2>
<ul>
  <li><a href="/patients/list.php">Patients (Form 1: Patient Record via Detail)</a></li>
  <li><a href="/wards/list.php">Wards (Form 2: Ward Record via Detail)</a></li>
  <li><a href="/doctors/list.php">Doctors (Form 3: Consultant Team Record via Detail)</a></li>
  <li><a href="/reports/q01_consultant_teams.php">Reports →</a></li>
</ul>
<?php require __DIR__ . '/../includes/footer.php'; ?>
