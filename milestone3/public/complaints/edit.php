<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$id = $_GET['id'] ?? $_POST['ComplaintID'] ?? null;
if ($id === null) { http_response_code(400); echo 'Missing id'; exit; }
$action = 'edit'; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_complaint($_POST);
    $row['ComplaintID'] = (int)$id;
    if (!$errors) {
        try {
            $stmt = db()->prepare("UPDATE COMPLAINT SET ComplaintName = ? WHERE ComplaintID = ?");
            $stmt->execute([$row['ComplaintName'], $id]);
            flash_set('Complaint updated.');
            redirect('list.php');
        } catch (PDOException $e) { $errors['_'] = friendly_db_error($e); }
    }
} else {
    $stmt = db()->prepare("SELECT * FROM COMPLAINT WHERE ComplaintID = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); echo 'Complaint not found'; exit; }
}
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Edit Complaint</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
