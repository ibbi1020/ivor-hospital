<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_post();
$pn  = $_POST['patient']      ?? null;
$cid = $_POST['complaint']    ?? null;
$tn  = $_POST['treatment_no'] ?? null;
if ($pn === null || $cid === null || $tn === null) { http_response_code(400); echo 'Missing keys'; exit; }
try {
    $stmt = db()->prepare("DELETE FROM TREATMENT_RECORD WHERE PatientNo = ? AND ComplaintID = ? AND TreatmentNo = ?");
    $stmt->execute([$pn, $cid, $tn]);
    flash_set('Treatment record deleted.');
} catch (PDOException $e) { flash_set(friendly_db_error($e), 'error'); }
redirect('list.php');
