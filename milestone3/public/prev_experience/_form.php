<?php
$docs = fetch_options("SELECT StaffNo, FName + ' ' + LName AS L FROM DOCTOR ORDER BY StaffNo");
$doc_opts = array_map(fn($r) => [$r['StaffNo'], $r['StaffNo'].' — '.$r['L']], $docs);
?>
<form method="post">
  <label>Doctor
    <?= select_field('StaffNo', $doc_opts, $row['StaffNo'] ?? null) ?>
    <?php if (!empty($errors['StaffNo'])): ?><span class="error"><?= h($errors['StaffNo']) ?></span><?php endif ?>
  </label>
  <label>From Date
    <input type="date" name="FromDate" value="<?= h($row['FromDate'] ?? '') ?>" required>
    <?php if (!empty($errors['FromDate'])): ?><span class="error"><?= h($errors['FromDate']) ?></span><?php endif ?>
  </label>
  <label>To Date
    <input type="date" name="ToDate" value="<?= h($row['ToDate'] ?? '') ?>" required>
    <?php if (!empty($errors['ToDate'])): ?><span class="error"><?= h($errors['ToDate']) ?></span><?php endif ?>
  </label>
  <label>Position
    <input type="text" name="Position" maxlength="50" value="<?= h($row['Position'] ?? '') ?>" required>
    <?php if (!empty($errors['Position'])): ?><span class="error"><?= h($errors['Position']) ?></span><?php endif ?>
  </label>
  <label>Establishment
    <input type="text" name="Establishment" maxlength="100" value="<?= h($row['Establishment'] ?? '') ?>" required>
    <?php if (!empty($errors['Establishment'])): ?><span class="error"><?= h($errors['Establishment']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
