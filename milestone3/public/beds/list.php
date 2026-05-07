<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("SELECT BedNo, WardName FROM BED ORDER BY BedNo")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Beds</h1>
<p><a class="btn" href="new.php">+ New Bed</a></p>
<table>
  <thead><tr><th>Bed No</th><th>Ward</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['BedNo']) ?></td>
        <td><?= h($r['WardName']) ?></td>
        <td class="actions">
          <a href="edit.php?id=<?= h($r['BedNo']) ?>">Edit</a>
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="id" value="<?= h($r['BedNo']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
