<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$cs = $_GET['consultant']  ?? $_POST['ConsultantStaffNo'] ?? null;
$dr = $_GET['doctor']      ?? $_POST['DoctorStaffNo']     ?? null;
$rd = $_GET['review_date'] ?? $_POST['ReviewDate']        ?? null;
if ($cs === null || $dr === null || $rd === null) { http_response_code(400); echo 'Missing keys'; exit; }
$action = 'edit'; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_performance_review($_POST);
    if (!$errors) {
        try {
            $stmt = db()->prepare("UPDATE PERFORMANCE_REVIEW SET Grade = ? WHERE ConsultantStaffNo = ? AND DoctorStaffNo = ? AND ReviewDate = ?");
            $stmt->execute([$row['Grade'], $cs, $dr, $rd]);
            flash_set('Review updated.');
            redirect('list.php');
        } catch (PDOException $e) { $errors['_'] = friendly_db_error($e); }
    }
} else {
    $stmt = db()->prepare("SELECT * FROM PERFORMANCE_REVIEW WHERE ConsultantStaffNo = ? AND DoctorStaffNo = ? AND ReviewDate = ?");
    $stmt->execute([$cs, $dr, $rd]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); echo 'Performance review not found'; exit; }
}
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Edit Performance Review</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
