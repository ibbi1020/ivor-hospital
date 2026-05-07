<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$id = $_GET['id'] ?? $_POST['TreatmentID'] ?? null;
if ($id === null) { http_response_code(400); echo 'Missing id'; exit; }
$action = 'edit'; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_treatment($_POST);
    $row['TreatmentID'] = (int)$id;
    if (!$errors) {
        try {
            $stmt = db()->prepare("UPDATE TREATMENT SET TreatmentDescription = ? WHERE TreatmentID = ?");
            $stmt->execute([$row['TreatmentDescription'], $id]);
            flash_set('Treatment updated.');
            redirect('list.php');
        } catch (PDOException $e) { $errors['_'] = friendly_db_error($e); }
    }
} else {
    $stmt = db()->prepare("SELECT * FROM TREATMENT WHERE TreatmentID = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); echo 'Treatment not found'; exit; }
}
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Edit Treatment</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
