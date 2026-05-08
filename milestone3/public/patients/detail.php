<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$id = $_GET['id'] ?? null;
if ($id === null || $id === '') {
    $patients = fetch_options("SELECT PatientNo, FName, LName FROM PATIENT ORDER BY PatientNo");
    $opts = array_map(fn($r) => [$r['PatientNo'], $r['PatientNo'].' — '.$r['FName'].' '.$r['LName']], $patients);
    require __DIR__ . '/../../includes/header.php'; ?>
    <h1>Patient Record</h1>
    <form method="get">
      <label>Patient
        <?= searchable_combobox('id', $opts, null, 'Type a patient name or ID...') ?>
      </label>
      <p style="margin-top:16px;"><button class="btn" type="submit">Open</button></p>
    </form>
    <?php require __DIR__ . '/../../includes/footer.php'; exit;
}

$pdo = db();
$s = $pdo->prepare("
  SELECT p.PatientNo, p.FName, p.LName, p.DOB, p.Address, p.DateAdmitted,
         d.StaffNo AS DoctorStaffNo, d.FName + ' ' + d.LName AS DoctorName,
         c.StaffNo AS ConsultantStaffNo, c.FName + ' ' + c.LName AS ConsultantName
  FROM PATIENT p
  JOIN DOCTOR d ON d.StaffNo = p.DoctorStaffNo
  JOIN CONSULTANT c ON c.StaffNo = d.ConsultantStaffNo
  WHERE p.PatientNo = ?");
$s->execute([$id]);
$p = $s->fetch();
if (!$p) { http_response_code(404); echo "Patient $id not found"; exit; }

$h = $pdo->prepare("
  SELECT tr.ComplaintID, c.ComplaintName,
         tr.TreatmentID, t.TreatmentDescription,
         tr.TreatmentNo, tr.TreatmentDate AS DateStarted,
         tr.DoctorStaffNo, dt.FName + ' ' + dt.LName AS TreatingDoctor,
         (SELECT MIN(tr2.TreatmentDate) FROM TREATMENT_RECORD tr2
            WHERE tr2.PatientNo = tr.PatientNo
              AND tr2.ComplaintID = tr.ComplaintID
              AND tr2.TreatmentNo > tr.TreatmentNo) AS DateEnded
  FROM TREATMENT_RECORD tr
  JOIN COMPLAINT c ON c.ComplaintID = tr.ComplaintID
  JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
  JOIN DOCTOR dt ON dt.StaffNo = tr.DoctorStaffNo
  WHERE tr.PatientNo = ?
  ORDER BY tr.ComplaintID, tr.TreatmentNo");
$h->execute([$id]);
$rows = $h->fetchAll();

require __DIR__ . '/../../includes/header.php'; ?>

<h1>Patient Record</h1>
<dl class="kv">
  <dt>Patient No</dt><dd><?= h($p['PatientNo']) ?></dd>
  <dt>Patient Name</dt><dd><?= h($p['FName'] . ' ' . $p['LName']) ?></dd>
  <dt>Date of Birth</dt><dd><?= h(as_date($p['DOB'])) ?></dd>
  <dt>Address</dt><dd><?= h($p['Address']) ?></dd>
  <dt>Date Admitted</dt><dd><?= h(as_date($p['DateAdmitted']) ?? '—') ?></dd>
  <dt>Doctor No</dt><dd><?= h($p['DoctorStaffNo']) ?></dd>
  <dt>Doctor Name</dt><dd><?= h($p['DoctorName']) ?></dd>
  <dt>Consultant</dt><dd><?= h($p['ConsultantName']) ?> (#<?= h($p['ConsultantStaffNo']) ?>)</dd>
</dl>

<h2>Medical History</h2>
<?php if (!$rows): ?>
  <p><em>No treatments recorded.</em></p>
<?php else: ?>
<table>
  <thead><tr>
    <th>Complaint Code</th><th>Complaint</th>
    <th>Treatment Code</th><th>Treatment</th>
    <th>Doctor</th><th>Date Started</th><th>Date Ended</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['ComplaintID']) ?></td>
      <td><?= h($r['ComplaintName']) ?></td>
      <td><?= h($r['TreatmentID']) ?></td>
      <td><?= h($r['TreatmentDescription']) ?></td>
      <td><?= h($r['TreatingDoctor']) ?></td>
      <td><?= h(as_date($r['DateStarted'])) ?></td>
      <td><?= h(as_date($r['DateEnded']) ?? 'ongoing') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>

<p style="margin-top:16px;"><a class="btn-secondary" href="list.php">← back to list</a></p>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
