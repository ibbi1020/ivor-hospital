<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$row = []; $errors = []; $action = 'new';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_nurse($_POST);
    if (!$errors) {
        try {
            $stmt = db()->prepare("INSERT INTO NURSE (StaffNo, FName, LName, Position, WardName, CareUnitNo) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$row['StaffNo'], $row['FName'], $row['LName'], $row['Position'], $row['WardName'], $row['CareUnitNo']]);
            flash_set('Nurse created.');
            redirect('list.php');
        } catch (PDOException $e) { $errors['_'] = friendly_db_error($e); }
    }
}
require __DIR__ . '/../../includes/header.php'; ?>
<h1>New Nurse</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
