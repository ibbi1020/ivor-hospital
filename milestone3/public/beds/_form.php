<?php
$wards = fetch_options("SELECT WardName FROM WARD ORDER BY WardName");
$opts = array_map(fn($r) => [$r['WardName'], $r['WardName']], $wards);
?>
<form method="post">
  <label>Bed No
    <input type="number" name="BedNo" value="<?= h($row['BedNo'] ?? '') ?>" <?= $action === 'edit' ? 'readonly' : '' ?> required>
    <?php if (!empty($errors['BedNo'])): ?><span class="error"><?= h($errors['BedNo']) ?></span><?php endif ?>
  </label>
  <label>Ward
    <?= select_field('WardName', $opts, $row['WardName'] ?? null) ?>
    <?php if (!empty($errors['WardName'])): ?><span class="error"><?= h($errors['WardName']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
