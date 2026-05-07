<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$id = $_GET['id'] ?? $_POST['StaffNo'] ?? null;
if ($id === null) { http_response_code(400); echo 'Missing id'; exit; }
$action = 'edit'; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_doctor($_POST);
    $row['StaffNo'] = (int)$id;
    if (!$errors) {
        try {
            $stmt = db()->prepare("UPDATE DOCTOR SET FName = ?, LName = ?, Position = ?, ConsultantStaffNo = ?, DateJoinedTeam = ? WHERE StaffNo = ?");
            $stmt->execute([$row['FName'], $row['LName'], $row['Position'], $row['ConsultantStaffNo'], $row['DateJoinedTeam'] ?: null, $id]);
            flash_set('Doctor updated.');
            redirect('list.php');
        } catch (PDOException $e) { $errors['_'] = friendly_db_error($e); }
    }
} else {
    $stmt = db()->prepare("SELECT * FROM DOCTOR WHERE StaffNo = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); echo 'Doctor not found'; exit; }
}
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Edit Doctor</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
