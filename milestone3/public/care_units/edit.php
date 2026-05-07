<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$id = $_GET['id'] ?? $_POST['CareUnitNo'] ?? null;
if ($id === null) { http_response_code(400); echo 'Missing id'; exit; }
$action = 'edit'; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_care_unit($_POST);
    $row['CareUnitNo'] = (int)$id;
    if (!$errors) {
        try {
            $stmt = db()->prepare("UPDATE CARE_UNIT SET WardName = ?, HeadNurseStaffNo = ? WHERE CareUnitNo = ?");
            $stmt->execute([$row['WardName'], $row['HeadNurseStaffNo'] ?: null, $id]);
            flash_set('Care unit updated.');
            redirect('list.php');
        } catch (PDOException $e) { $errors['_'] = friendly_db_error($e); }
    }
} else {
    $stmt = db()->prepare("SELECT * FROM CARE_UNIT WHERE CareUnitNo = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); echo 'Care unit not found'; exit; }
}
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Edit Care Unit</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
