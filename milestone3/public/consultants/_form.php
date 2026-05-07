<?php
$specialties = fetch_options("SELECT SpecialtyID, SpecialtyName FROM SPECIALTY ORDER BY SpecialtyName");
$opts = array_map(fn($r) => [$r['SpecialtyID'], $r['SpecialtyName']], $specialties);
?>
<form method="post">
  <label>Staff No
    <input type="number" name="StaffNo" value="<?= h($row['StaffNo'] ?? '') ?>" <?= $action === 'edit' ? 'readonly' : '' ?> required>
    <?php if (!empty($errors['StaffNo'])): ?><span class="error"><?= h($errors['StaffNo']) ?></span><?php endif ?>
  </label>
  <label>First Name
    <input type="text" name="FName" maxlength="50" value="<?= h($row['FName'] ?? '') ?>" required>
    <?php if (!empty($errors['FName'])): ?><span class="error"><?= h($errors['FName']) ?></span><?php endif ?>
  </label>
  <label>Last Name
    <input type="text" name="LName" maxlength="50" value="<?= h($row['LName'] ?? '') ?>" required>
    <?php if (!empty($errors['LName'])): ?><span class="error"><?= h($errors['LName']) ?></span><?php endif ?>
  </label>
  <label>Specialty
    <?= select_field('SpecialtyID', $opts, $row['SpecialtyID'] ?? null) ?>
    <?php if (!empty($errors['SpecialtyID'])): ?><span class="error"><?= h($errors['SpecialtyID']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
