<form method="post">
  <label>Complaint ID
    <input type="number" name="ComplaintID" value="<?= h($row['ComplaintID'] ?? '') ?>" <?= $action === 'edit' ? 'readonly' : '' ?> required>
    <?php if (!empty($errors['ComplaintID'])): ?><span class="error"><?= h($errors['ComplaintID']) ?></span><?php endif ?>
  </label>
  <label>Complaint Name
    <input type="text" name="ComplaintName" maxlength="100" value="<?= h($row['ComplaintName'] ?? '') ?>" required>
    <?php if (!empty($errors['ComplaintName'])): ?><span class="error"><?= h($errors['ComplaintName']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
