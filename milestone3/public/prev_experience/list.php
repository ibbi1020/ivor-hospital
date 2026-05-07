<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("
  SELECT pe.StaffNo, d.FName + ' ' + d.LName AS DoctorName,
         pe.FromDate, pe.ToDate, pe.Position, pe.Establishment
  FROM DOCTOR_PREV_EXPERIENCE pe
  JOIN DOCTOR d ON d.StaffNo = pe.StaffNo
  ORDER BY pe.StaffNo, pe.FromDate")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Doctor Previous Experience</h1>
<p><a class="btn" href="new.php">+ New Entry</a></p>
<table>
  <thead><tr><th>Doctor</th><th>From</th><th>To</th><th>Position</th><th>Establishment</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): $fd = as_date($r['FromDate']); ?>
      <tr>
        <td><?= h($r['StaffNo']) ?> — <?= h($r['DoctorName']) ?></td>
        <td><?= h($fd) ?></td>
        <td><?= h(as_date($r['ToDate'])) ?></td>
        <td><?= h($r['Position']) ?></td>
        <td><?= h($r['Establishment']) ?></td>
        <td class="actions">
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="staff" value="<?= h($r['StaffNo']) ?>">
            <input type="hidden" name="from" value="<?= h($fd) ?>">
            <input type="hidden" name="position" value="<?= h($r['Position']) ?>">
            <input type="hidden" name="establishment" value="<?= h($r['Establishment']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
