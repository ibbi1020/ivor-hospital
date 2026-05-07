<?php
$consultants = fetch_options("SELECT StaffNo, FName + ' ' + LName AS L FROM CONSULTANT ORDER BY StaffNo");
$cons_opts = array_map(fn($r) => [$r['StaffNo'], $r['StaffNo'].' — '.$r['L']], $consultants);
$pos_opts = [['s','student'],['jh','junior houseman'],['sh','senior houseman'],['ar','assistant registrar'],['r','registrar']];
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
  <label>Position
    <?= select_field('Position', $pos_opts, $row['Position'] ?? null) ?>
    <?php if (!empty($errors['Position'])): ?><span class="error"><?= h($errors['Position']) ?></span><?php endif ?>
  </label>
  <label>Consultant
    <?= select_field('ConsultantStaffNo', $cons_opts, $row['ConsultantStaffNo'] ?? null) ?>
    <?php if (!empty($errors['ConsultantStaffNo'])): ?><span class="error"><?= h($errors['ConsultantStaffNo']) ?></span><?php endif ?>
  </label>
  <label>Date Joined Team
    <input type="date" name="DateJoinedTeam" value="<?= h(as_date($row['DateJoinedTeam'] ?? null) ?? '') ?>">
    <?php if (!empty($errors['DateJoinedTeam'])): ?><span class="error"><?= h($errors['DateJoinedTeam']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
