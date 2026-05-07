<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pdo = db();
$patients = $pdo->query("SELECT PatientNo, FName + ' ' + LName AS L FROM PATIENT ORDER BY PatientNo")->fetchAll();
$patient_id = $_GET['patient'] ?? null;

$header_sql = $detail_sql = '';
$header = null; $details = [];
if ($patient_id !== null && $patient_id !== '') {
    $header_sql = <<<SQL
SELECT p.PatientNo, p.FName + ' ' + p.LName AS Patient, p.DOB, p.Address,
       p.WardName, p.CareUnitNo, p.BedNo, p.DateAdmitted,
       d.FName + ' ' + d.LName AS Doctor,
       c.FName + ' ' + c.LName AS Consultant
FROM PATIENT p
JOIN DOCTOR d ON d.StaffNo = p.DoctorStaffNo
JOIN CONSULTANT c ON c.StaffNo = d.ConsultantStaffNo
WHERE p.PatientNo = ?
SQL;
    $s = $pdo->prepare($header_sql); $s->execute([$patient_id]); $header = $s->fetch();

    $detail_sql = <<<SQL
SELECT cm.ComplaintName,
       tr.TreatmentNo, tr.TreatmentDate,
       tt.TreatmentDescription,
       dt.FName + ' ' + dt.LName AS TreatingDoctor
FROM PATIENT_COMPLAINT pc
JOIN COMPLAINT cm ON cm.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT_RECORD tr ON tr.PatientNo = pc.PatientNo AND tr.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT tt ON tt.TreatmentID = tr.TreatmentID
LEFT JOIN DOCTOR dt    ON dt.StaffNo = tr.DoctorStaffNo
WHERE pc.PatientNo = ?
ORDER BY pc.ComplaintID, tr.TreatmentNo
SQL;
    $s = $pdo->prepare($detail_sql); $s->execute([$patient_id]); $details = $s->fetchAll();
}

require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q10 — Full medical details for a patient</h1>
<form method="get" style="margin-bottom:16px;">
  <label>Patient
    <select name="patient" required>
      <option value="">— choose —</option>
      <?php foreach ($patients as $p): $sel = ((string)$p['PatientNo'] === (string)$patient_id) ? ' selected' : ''; ?>
        <option value="<?= h($p['PatientNo']) ?>"<?= $sel ?>><?= h($p['PatientNo'].' — '.$p['L']) ?></option>
      <?php endforeach ?>
    </select>
  </label>
  <p style="margin-top:16px;"><button class="btn" type="submit">Run</button></p>
</form>

<?php if ($header): ?>
<dl class="kv">
  <dt>Patient No</dt><dd><?= h($header['PatientNo']) ?></dd>
  <dt>Name</dt><dd><?= h($header['Patient']) ?></dd>
  <dt>DOB</dt><dd><?= h(as_date($header['DOB'])) ?></dd>
  <dt>Address</dt><dd><?= h($header['Address']) ?></dd>
  <dt>Ward / Care Unit / Bed</dt><dd><?= h($header['WardName']) ?> / <?= h($header['CareUnitNo']) ?> / <?= h($header['BedNo'] ?? '—') ?></dd>
  <dt>Admitted</dt><dd><?= h(as_date($header['DateAdmitted']) ?? '—') ?></dd>
  <dt>Doctor / Consultant</dt><dd><?= h($header['Doctor']) ?> / <?= h($header['Consultant']) ?></dd>
</dl>

<h2>Treatments</h2>
<table>
  <thead><tr><th>Complaint</th><th>#</th><th>Date</th><th>Treatment</th><th>Doctor</th></tr></thead>
  <tbody>
  <?php foreach ($details as $r): ?>
    <tr>
      <td><?= h($r['ComplaintName']) ?></td>
      <td><?= h($r['TreatmentNo'] ?? '—') ?></td>
      <td><?= h(as_date($r['TreatmentDate']) ?? '—') ?></td>
      <td><?= h($r['TreatmentDescription'] ?? '—') ?></td>
      <td><?= h($r['TreatingDoctor'] ?? '—') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL (header)</summary><pre><?= h($header_sql) ?></pre></details>
<details class="sql"><summary>SQL (details)</summary><pre><?= h($detail_sql) ?></pre></details>
<?php elseif ($patient_id): ?>
<p><em>Patient not found.</em></p>
<?php endif ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
