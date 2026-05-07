<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("
  SELECT w.WardName, w.SpecialtyID, s.SpecialtyName
  FROM WARD w JOIN SPECIALTY s ON s.SpecialtyID = w.SpecialtyID
  ORDER BY w.WardName")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Wards</h1>
<p><a class="btn" href="new.php">+ New Ward</a></p>
<table>
  <thead><tr><th>Ward Name</th><th>Specialty</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['WardName']) ?></td>
        <td><?= h($r['SpecialtyName']) ?></td>
        <td class="actions">
          <a href="detail.php?ward=<?= h(rawurlencode($r['WardName'])) ?>">View</a>
          <a href="edit.php?id=<?= h(rawurlencode($r['WardName'])) ?>">Edit</a>
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="id" value="<?= h($r['WardName']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
