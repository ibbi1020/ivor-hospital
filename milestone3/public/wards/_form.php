<?php
$specialties = fetch_options("SELECT SpecialtyID, SpecialtyName FROM SPECIALTY ORDER BY SpecialtyName");
$opts = array_map(fn($r) => [$r['SpecialtyID'], $r['SpecialtyName']], $specialties);
?>
<form method="post">
  <label>Ward Name
    <input type="text" name="WardName" maxlength="50" value="<?= h($row['WardName'] ?? '') ?>" <?= $action === 'edit' ? 'readonly' : '' ?> required>
    <?php if (!empty($errors['WardName'])): ?><span class="error"><?= h($errors['WardName']) ?></span><?php endif ?>
  </label>
  <label>Specialty
    <?= select_field('SpecialtyID', $opts, $row['SpecialtyID'] ?? null) ?>
    <?php if (!empty($errors['SpecialtyID'])): ?><span class="error"><?= h($errors['SpecialtyID']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
