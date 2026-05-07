<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$id = $_GET['id'] ?? $_POST['PatientNo'] ?? null;
if ($id === null) { http_response_code(400); echo 'Missing id'; exit; }
$action = 'edit'; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_patient($_POST);
    $row['PatientNo'] = (int)$id;
    if (!$errors) {
        try {
            $stmt = db()->prepare("UPDATE PATIENT SET FName=?, LName=?, DOB=?, Address=?, WardName=?, CareUnitNo=?, BedNo=?, DoctorStaffNo=?, DateAdmitted=? WHERE PatientNo=?");
            $stmt->execute([$row['FName'], $row['LName'], $row['DOB'], $row['Address'], $row['WardName'], $row['CareUnitNo'], $row['BedNo'] ?: null, $row['DoctorStaffNo'], $row['DateAdmitted'] ?: null, $id]);
            flash_set('Patient updated.');
            redirect('list.php');
        } catch (PDOException $e) { $errors['_'] = friendly_db_error($e); }
    }
} else {
    $stmt = db()->prepare("SELECT * FROM PATIENT WHERE PatientNo = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); echo 'Patient not found'; exit; }
}
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Edit Patient</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
