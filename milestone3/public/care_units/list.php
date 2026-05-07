<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("
  SELECT cu.CareUnitNo, cu.WardName, cu.HeadNurseStaffNo,
         n.FName + ' ' + n.LName AS HeadNurseName
  FROM CARE_UNIT cu
  LEFT JOIN NURSE n ON n.StaffNo = cu.HeadNurseStaffNo
  ORDER BY cu.CareUnitNo")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Care Units</h1>
<p><a class="btn" href="new.php">+ New Care Unit</a></p>
<table>
  <thead><tr><th>No</th><th>Ward</th><th>Head Nurse</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['CareUnitNo']) ?></td>
        <td><?= h($r['WardName']) ?></td>
        <td><?= h($r['HeadNurseName'] ?? '—') ?></td>
        <td class="actions">
          <a href="edit.php?id=<?= h($r['CareUnitNo']) ?>">Edit</a>
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="id" value="<?= h($r['CareUnitNo']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
