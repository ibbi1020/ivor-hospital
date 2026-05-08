<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("
  SELECT StaffNo, FName, LName, Position, WardName, CareUnitNo
  FROM NURSE ORDER BY StaffNo")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Nurses</h1>
<p><a class="btn" href="new.php">+ New Nurse</a></p>
<table>
  <thead><tr><th>Staff No</th><th>Name</th><th>Position</th><th>Ward</th><th>Care Unit</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['StaffNo']) ?></td>
        <td><?= h($r['FName'] . ' ' . $r['LName']) ?></td>
        <td><?= h(position_label($r['Position'])) ?></td>
        <td><?= h($r['WardName']) ?></td>
        <td><?= h($r['CareUnitNo']) ?></td>
        <td class="actions">
          <a href="edit.php?id=<?= h($r['StaffNo']) ?>">Edit</a>
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="id" value="<?= h($r['StaffNo']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
