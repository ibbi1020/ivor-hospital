<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pdo = db();
$complaints = $pdo->query("SELECT ComplaintID, ComplaintName FROM COMPLAINT ORDER BY ComplaintID")->fetchAll();
$cid   = $_GET['complaint']  ?? null;
$start = $_GET['start_date'] ?? null;
$end   = $_GET['end_date']   ?? null;

$rows = []; $sql = ''; $error = null;
if ($cid && $start && $end) {
    if (DateTime::createFromFormat('Y-m-d', $start) === false || DateTime::createFromFormat('Y-m-d', $end) === false) {
        $error = 'Dates must be YYYY-MM-DD.';
    } else {
        $sql = <<<SQL
SELECT tr.PatientNo, p.FName + ' ' + p.LName AS Patient,
       tr.TreatmentDate,
       t.TreatmentID, t.TreatmentDescription,
       d.FName + ' ' + d.LName AS Doctor
FROM TREATMENT_RECORD tr
JOIN PATIENT p ON p.PatientNo = tr.PatientNo
JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
JOIN DOCTOR d ON d.StaffNo = tr.DoctorStaffNo
WHERE tr.ComplaintID = ?
  AND tr.TreatmentDate BETWEEN ? AND ?
ORDER BY t.TreatmentID, tr.TreatmentDate
SQL;
        $s = $pdo->prepare($sql);
        $s->execute([$cid, $start, $end]);
        $rows = $s->fetchAll();
    }
}

require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q11 — Treatments given for a complaint between two dates</h1>
<form method="get" style="margin-bottom:16px;">
  <label>Complaint
    <select name="complaint" required>
      <option value="">— choose —</option>
      <?php foreach ($complaints as $c): $sel = ((string)$c['ComplaintID'] === (string)$cid) ? ' selected' : ''; ?>
        <option value="<?= h($c['ComplaintID']) ?>"<?= $sel ?>><?= h($c['ComplaintID'].' — '.$c['ComplaintName']) ?></option>
      <?php endforeach ?>
    </select>
  </label>
  <label>Start date <input type="date" name="start_date" value="<?= h($start) ?>" required></label>
  <label>End date   <input type="date" name="end_date"   value="<?= h($end)   ?>" required></label>
  <p style="margin-top:16px;"><button class="btn" type="submit">Run</button></p>
</form>

<?php if ($error): ?><div class="error-banner"><?= h($error) ?></div><?php endif ?>
<?php if ($cid && $start && $end && !$error): ?>
<table>
  <thead><tr><th>Treatment ID</th><th>Treatment</th><th>Date</th><th>Patient</th><th>Doctor</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['TreatmentID']) ?></td>
      <td><?= h($r['TreatmentDescription']) ?></td>
      <td><?= h(as_date($r['TreatmentDate'])) ?></td>
      <td><?= h($r['PatientNo']) ?> — <?= h($r['Patient']) ?></td>
      <td><?= h($r['Doctor']) ?></td>
    </tr>
  <?php endforeach ?>
  <?php if (!$rows): ?><tr><td colspan="5"><em>No treatments matched.</em></td></tr><?php endif ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php endif ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
