<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("SELECT ComplaintID, ComplaintName FROM COMPLAINT ORDER BY ComplaintID")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Complaints</h1>
<p><a class="btn" href="new.php">+ New Complaint</a></p>
<table>
  <thead><tr><th>ID</th><th>Name</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['ComplaintID']) ?></td>
        <td><?= h($r['ComplaintName']) ?></td>
        <td class="actions">
          <a href="edit.php?id=<?= h($r['ComplaintID']) ?>">Edit</a>
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="id" value="<?= h($r['ComplaintID']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
