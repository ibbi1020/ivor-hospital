<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pdo = db();
$id = $_GET['id'] ?? null;

if ($id === null || $id === '') {
    $doctors = $pdo->query("SELECT StaffNo, FName, LName, Position FROM DOCTOR ORDER BY StaffNo")->fetchAll();
    $opts = array_map(fn($r) => [$r['StaffNo'], $r['StaffNo'].' — '.$r['FName'].' '.$r['LName'].' ('.position_label($r['Position']).')'], $doctors);
    require __DIR__ . '/../../includes/header.php'; ?>
    <h1>Consultant Team Record</h1>
    <form method="get">
      <label>Doctor
        <?= searchable_combobox('id', $opts, null, 'Type a doctor name or ID...') ?>
      </label>
      <p style="margin-top:16px;"><button class="btn" type="submit">Open</button></p>
    </form>
    <?php require __DIR__ . '/../../includes/footer.php'; exit;
}

$s = $pdo->prepare("
  SELECT d.StaffNo, d.FName, d.LName, d.Position, d.DateJoinedTeam,
         c.StaffNo AS ConsultantStaffNo, c.FName + ' ' + c.LName AS ConsultantName
  FROM DOCTOR d JOIN CONSULTANT c ON c.StaffNo = d.ConsultantStaffNo
  WHERE d.StaffNo = ?");
$s->execute([$id]);
$d = $s->fetch();
if (!$d) { http_response_code(404); echo "Doctor $id not found"; exit; }

$pe = $pdo->prepare("SELECT FromDate, ToDate, Position, Establishment FROM DOCTOR_PREV_EXPERIENCE WHERE StaffNo = ? ORDER BY FromDate");
$pe->execute([$id]);
$prev = $pe->fetchAll();

$pr = $pdo->prepare("SELECT ReviewDate, Grade FROM PERFORMANCE_REVIEW WHERE DoctorStaffNo = ? ORDER BY ReviewDate");
$pr->execute([$id]);
$reviews = $pr->fetchAll();

require __DIR__ . '/../../includes/header.php'; ?>

<h1>Consultant Team Record</h1>
<dl class="kv">
  <dt>Staff No</dt><dd><?= h($d['StaffNo']) ?></dd>
  <dt>Name</dt><dd><?= h($d['FName'] . ' ' . $d['LName']) ?></dd>
  <dt>Position</dt><dd><?= h(position_label($d['Position'])) ?></dd>
  <dt>Date joined team</dt><dd><?= h(as_date($d['DateJoinedTeam']) ?? '—') ?></dd>
  <dt>Consultant</dt><dd><?= h($d['ConsultantName']) ?> (#<?= h($d['ConsultantStaffNo']) ?>)</dd>
</dl>

<h2>Previous Experience</h2>
<?php if (!$prev): ?>
  <p><em>No previous experience recorded.</em></p>
<?php else: ?>
<table>
  <thead><tr><th>From Date</th><th>To Date</th><th>Position</th><th>Establishment</th></tr></thead>
  <tbody>
  <?php foreach ($prev as $r): ?>
    <tr>
      <td><?= h(as_date($r['FromDate'])) ?></td>
      <td><?= h(as_date($r['ToDate'])) ?></td>
      <td><?= h(position_label($r['Position'])) ?></td>
      <td><?= h($r['Establishment']) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>

<h2>Progress</h2>
<?php if (!$reviews): ?>
  <p><em>No performance reviews recorded.</em></p>
<?php else: ?>
<table>
  <thead><tr><th>Date</th><th>Performance Grade</th></tr></thead>
  <tbody>
  <?php foreach ($reviews as $r): ?>
    <tr>
      <td><?= h(as_date($r['ReviewDate'])) ?></td>
      <td><?= h($r['Grade']) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>

<p style="margin-top:16px;"><a class="btn-secondary" href="list.php">← back to doctors</a></p>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
