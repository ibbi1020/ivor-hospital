<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("SELECT SpecialtyID, SpecialtyName FROM SPECIALTY ORDER BY SpecialtyID")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Specialties</h1>
<p><a class="btn" href="new.php">+ New Specialty</a></p>
<table>
  <thead><tr><th>ID</th><th>Name</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['SpecialtyID']) ?></td>
        <td><?= h($r['SpecialtyName']) ?></td>
        <td class="actions">
          <a href="edit.php?id=<?= h($r['SpecialtyID']) ?>">Edit</a>
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="id" value="<?= h($r['SpecialtyID']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
