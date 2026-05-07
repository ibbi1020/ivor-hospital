<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$row = []; $errors = []; $action = 'new';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_treatment_record($_POST, false);
    if (!$errors) {
        try {
            $pdo = db();
            $s = $pdo->prepare("SELECT COALESCE(MAX(TreatmentNo), 0) + 1 AS nxt FROM TREATMENT_RECORD WHERE PatientNo = ? AND ComplaintID = ?");
            $s->execute([$row['PatientNo'], $row['ComplaintID']]);
            $row['TreatmentNo'] = (int)$s->fetch()['nxt'];

            $stmt = $pdo->prepare("INSERT INTO TREATMENT_RECORD (PatientNo, ComplaintID, TreatmentNo, TreatmentDate, TreatmentID, DoctorStaffNo) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$row['PatientNo'], $row['ComplaintID'], $row['TreatmentNo'], $row['TreatmentDate'], $row['TreatmentID'], $row['DoctorStaffNo']]);
            flash_set('Treatment record created (TreatmentNo = ' . $row['TreatmentNo'] . ').');
            redirect('list.php');
        } catch (PDOException $e) { $errors['_'] = friendly_db_error($e); }
    }
}
require __DIR__ . '/../../includes/header.php'; ?>
<h1>New Treatment Record</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
