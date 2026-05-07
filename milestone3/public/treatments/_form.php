<form method="post">
  <label>Treatment ID
    <input type="number" name="TreatmentID" value="<?= h($row['TreatmentID'] ?? '') ?>" <?= $action === 'edit' ? 'readonly' : '' ?> required>
    <?php if (!empty($errors['TreatmentID'])): ?><span class="error"><?= h($errors['TreatmentID']) ?></span><?php endif ?>
  </label>
  <label>Treatment Description
    <input type="text" name="TreatmentDescription" maxlength="200" value="<?= h($row['TreatmentDescription'] ?? '') ?>" required>
    <?php if (!empty($errors['TreatmentDescription'])): ?><span class="error"><?= h($errors['TreatmentDescription']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
