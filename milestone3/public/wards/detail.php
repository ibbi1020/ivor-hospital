<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pdo = db();
$wards = $pdo->query("SELECT WardName FROM WARD ORDER BY WardName")->fetchAll();
$ward = $_GET['ward'] ?? null;

if ($ward === null) {
    require __DIR__ . '/../../includes/header.php'; ?>
    <h1>Ward Record</h1>
    <form method="get">
      <label>Ward Name
        <select name="ward" required>
          <option value="">— choose —</option>
          <?php foreach ($wards as $w): ?>
            <option><?= h($w['WardName']) ?></option>
          <?php endforeach ?>
        </select>
      </label>
      <p style="margin-top:16px;"><button class="btn" type="submit">Open</button></p>
    </form>
    <?php require __DIR__ . '/../../includes/footer.php'; exit;
}

$s = $pdo->prepare("
  SELECT w.WardName, s.SpecialtyName
  FROM WARD w JOIN SPECIALTY s ON s.SpecialtyID = w.SpecialtyID
  WHERE w.WardName = ?");
$s->execute([$ward]);
$w = $s->fetch();
if (!$w) { http_response_code(404); echo "Ward not found"; exit; }

$nurse_q = $pdo->prepare("SELECT StaffNo, FName, LName, Position, CareUnitNo FROM NURSE WHERE WardName = ? ORDER BY Position, StaffNo");
$nurse_q->execute([$ward]);
$nurses = $nurse_q->fetchAll();

$by_pos = ['day_sister'=>[], 'night_sister'=>[], 'staff_nurse'=>[], 'non_registered'=>[]];
foreach ($nurses as $n) $by_pos[$n['Position']][] = $n;

$pat_q = $pdo->prepare("
  SELECT p.PatientNo, p.FName + ' ' + p.LName AS PatientName,
         p.CareUnitNo, p.BedNo,
         c.FName + ' ' + c.LName AS ConsultantName,
         p.DateAdmitted
  FROM PATIENT p
  JOIN DOCTOR d ON d.StaffNo = p.DoctorStaffNo
  JOIN CONSULTANT c ON c.StaffNo = d.ConsultantStaffNo
  WHERE p.WardName = ?
  ORDER BY p.PatientNo");
$pat_q->execute([$ward]);
$patients = $pat_q->fetchAll();

require __DIR__ . '/../../includes/header.php'; ?>

<h1>Ward Record</h1>
<dl class="kv">
  <dt>Ward Name</dt><dd><?= h($w['WardName']) ?></dd>
  <dt>Specialty</dt><dd><?= h($w['SpecialtyName']) ?></dd>
  <dt>Day Sister</dt><dd><?= $by_pos['day_sister'] ? h($by_pos['day_sister'][0]['FName'] . ' ' . $by_pos['day_sister'][0]['LName']) : '—' ?></dd>
  <dt>Night Sister</dt><dd><?= $by_pos['night_sister'] ? h($by_pos['night_sister'][0]['FName'] . ' ' . $by_pos['night_sister'][0]['LName']) : '—' ?></dd>
  <dt>Staff Nurses</dt><dd><?= h(implode(', ', array_map(fn($n) => $n['FName'] . ' ' . $n['LName'], $by_pos['staff_nurse']))) ?: '—' ?></dd>
  <dt>Non-registered Nurses</dt><dd><?= h(implode(', ', array_map(fn($n) => $n['FName'] . ' ' . $n['LName'], $by_pos['non_registered']))) ?: '—' ?></dd>
</dl>

<h2>Patient Information</h2>
<?php if (!$patients): ?>
  <p><em>No patients on this ward.</em></p>
<?php else: ?>
<table>
  <thead><tr>
    <th>Patient No</th><th>Name</th><th>Care Unit</th><th>Bed</th><th>Consultant</th><th>Date Admitted</th>
  </tr></thead>
  <tbody>
  <?php foreach ($patients as $p): ?>
    <tr>
      <td><?= h($p['PatientNo']) ?></td>
      <td><?= h($p['PatientName']) ?></td>
      <td><?= h($p['CareUnitNo']) ?></td>
      <td><?= h($p['BedNo'] ?? '—') ?></td>
      <td><?= h($p['ConsultantName']) ?></td>
      <td><?= h(as_date($p['DateAdmitted']) ?? '—') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>

<p style="margin-top:16px;">
  <a class="btn-secondary" href="detail.php">← choose another ward</a>
  <a class="btn-secondary" href="list.php">all wards</a>
</p>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
