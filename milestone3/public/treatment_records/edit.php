<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$pn  = $_GET['patient']      ?? $_POST['PatientNo']    ?? null;
$cid = $_GET['complaint']    ?? $_POST['ComplaintID']  ?? null;
$tn  = $_GET['treatment_no'] ?? $_POST['TreatmentNo']  ?? null;
if ($pn === null || $cid === null || $tn === null) { http_response_code(400); echo 'Missing keys'; exit; }
$action = 'edit'; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_treatment_record($_POST, true);
    if (!$errors) {
        try {
            $stmt = db()->prepare("UPDATE TREATMENT_RECORD SET TreatmentDate = ?, TreatmentID = ?, DoctorStaffNo = ? WHERE PatientNo = ? AND ComplaintID = ? AND TreatmentNo = ?");
            $stmt->execute([$row['TreatmentDate'], $row['TreatmentID'], $row['DoctorStaffNo'], $pn, $cid, $tn]);
            flash_set('Treatment record updated.');
            redirect('list.php');
        } catch (PDOException $e) { $errors['_'] = friendly_db_error($e); }
    }
} else {
    $stmt = db()->prepare("SELECT * FROM TREATMENT_RECORD WHERE PatientNo = ? AND ComplaintID = ? AND TreatmentNo = ?");
    $stmt->execute([$pn, $cid, $tn]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); echo 'Treatment record not found'; exit; }
    $row['TreatmentDate'] = as_date($row['TreatmentDate']);
}
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Edit Treatment Record</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
