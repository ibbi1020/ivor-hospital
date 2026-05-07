<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("SELECT TreatmentID, TreatmentDescription FROM TREATMENT ORDER BY TreatmentID")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Treatments</h1>
<p><a class="btn" href="new.php">+ New Treatment</a></p>
<table>
  <thead><tr><th>ID</th><th>Description</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['TreatmentID']) ?></td>
        <td><?= h($r['TreatmentDescription']) ?></td>
        <td class="actions">
          <a href="edit.php?id=<?= h($r['TreatmentID']) ?>">Edit</a>
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="id" value="<?= h($r['TreatmentID']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
