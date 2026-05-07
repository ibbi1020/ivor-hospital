<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("
  SELECT pc.PatientNo, pc.ComplaintID,
         p.FName + ' ' + p.LName AS PatientName,
         c.ComplaintName
  FROM PATIENT_COMPLAINT pc
  JOIN PATIENT p   ON p.PatientNo = pc.PatientNo
  JOIN COMPLAINT c ON c.ComplaintID = pc.ComplaintID
  ORDER BY pc.PatientNo, pc.ComplaintID")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Patient ↔ Complaint links</h1>
<p><a class="btn" href="new.php">+ New link</a></p>
<table>
  <thead><tr><th>Patient</th><th>Complaint</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['PatientNo']) ?> — <?= h($r['PatientName']) ?></td>
        <td><?= h($r['ComplaintID']) ?> — <?= h($r['ComplaintName']) ?></td>
        <td class="actions">
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="patient" value="<?= h($r['PatientNo']) ?>">
            <input type="hidden" name="complaint" value="<?= h($r['ComplaintID']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
