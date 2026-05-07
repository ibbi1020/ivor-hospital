<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("
  SELECT pr.ConsultantStaffNo, pr.DoctorStaffNo, pr.ReviewDate, pr.Grade,
         c.FName + ' ' + c.LName AS ConsultantName,
         d.FName + ' ' + d.LName AS DoctorName
  FROM PERFORMANCE_REVIEW pr
  JOIN CONSULTANT c ON c.StaffNo = pr.ConsultantStaffNo
  JOIN DOCTOR d     ON d.StaffNo = pr.DoctorStaffNo
  ORDER BY pr.ConsultantStaffNo, pr.DoctorStaffNo, pr.ReviewDate")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Performance Reviews</h1>
<p><a class="btn" href="new.php">+ New Review</a></p>
<table>
  <thead><tr><th>Consultant</th><th>Doctor</th><th>Review Date</th><th>Grade</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): $rd = as_date($r['ReviewDate']); ?>
      <tr>
        <td><?= h($r['ConsultantStaffNo']) ?> — <?= h($r['ConsultantName']) ?></td>
        <td><?= h($r['DoctorStaffNo']) ?> — <?= h($r['DoctorName']) ?></td>
        <td><?= h($rd) ?></td>
        <td><?= h($r['Grade']) ?></td>
        <td class="actions">
          <a href="edit.php?consultant=<?= h($r['ConsultantStaffNo']) ?>&doctor=<?= h($r['DoctorStaffNo']) ?>&review_date=<?= h($rd) ?>">Edit</a>
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="consultant" value="<?= h($r['ConsultantStaffNo']) ?>">
            <input type="hidden" name="doctor" value="<?= h($r['DoctorStaffNo']) ?>">
            <input type="hidden" name="review_date" value="<?= h($rd) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
