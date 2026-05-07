<form method="post">
  <label>Specialty ID
    <input type="number" name="SpecialtyID" value="<?= h($row['SpecialtyID'] ?? '') ?>" <?= $action === 'edit' ? 'readonly' : '' ?> required>
    <?php if (!empty($errors['SpecialtyID'])): ?><span class="error"><?= h($errors['SpecialtyID']) ?></span><?php endif ?>
  </label>
  <label>Specialty Name
    <input type="text" name="SpecialtyName" maxlength="100" value="<?= h($row['SpecialtyName'] ?? '') ?>" required>
    <?php if (!empty($errors['SpecialtyName'])): ?><span class="error"><?= h($errors['SpecialtyName']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;">
    <button class="btn">Save</button>
    <a class="btn-secondary" href="list.php">Cancel</a>
  </p>
</form>
