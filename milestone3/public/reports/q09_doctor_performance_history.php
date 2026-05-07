<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pdo = db();
$doctors = $pdo->query("SELECT StaffNo, FName + ' ' + LName AS L FROM DOCTOR ORDER BY StaffNo")->fetchAll();
$doctor_id = $_GET['doctor'] ?? null;

$rows = []; $sql = '';
if ($doctor_id !== null && $doctor_id !== '') {
    $sql = <<<SQL
SELECT pr.ReviewDate, pr.Grade,
       c.StaffNo AS ConsultantID, c.FName + ' ' + c.LName AS Consultant
FROM PERFORMANCE_REVIEW pr
JOIN CONSULTANT c ON c.StaffNo = pr.ConsultantStaffNo
WHERE pr.DoctorStaffNo = ?
ORDER BY pr.ReviewDate
SQL;
    $s = $pdo->prepare($sql);
    $s->execute([$doctor_id]);
    $rows = $s->fetchAll();
}

require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q9 — Performance history for a doctor</h1>
<form method="get" style="margin-bottom:16px;">
  <label>Doctor
    <select name="doctor" required>
      <option value="">— choose —</option>
      <?php foreach ($doctors as $d): $sel = ((string)$d['StaffNo'] === (string)$doctor_id) ? ' selected' : ''; ?>
        <option value="<?= h($d['StaffNo']) ?>"<?= $sel ?>><?= h($d['StaffNo'].' — '.$d['L']) ?></option>
      <?php endforeach ?>
    </select>
  </label>
  <p style="margin-top:16px;"><button class="btn" type="submit">Run</button></p>
</form>

<?php if ($doctor_id): ?>
<table>
  <thead><tr><th>Date</th><th>Grade</th><th>Consultant</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h(as_date($r['ReviewDate'])) ?></td>
      <td><?= h($r['Grade']) ?></td>
      <td><?= h($r['Consultant']) ?> (#<?= h($r['ConsultantID']) ?>)</td>
    </tr>
  <?php endforeach ?>
  <?php if (!$rows): ?><tr><td colspan="3"><em>No reviews for this doctor.</em></td></tr><?php endif ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php endif ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
