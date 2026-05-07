<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_post();
$p = $_POST['patient'] ?? null;
$c = $_POST['complaint'] ?? null;
if ($p === null || $c === null) { http_response_code(400); echo 'Missing keys'; exit; }
try {
    $stmt = db()->prepare("DELETE FROM PATIENT_COMPLAINT WHERE PatientNo = ? AND ComplaintID = ?");
    $stmt->execute([$p, $c]);
    flash_set('Link deleted.');
} catch (PDOException $e) { flash_set(friendly_db_error($e), 'error'); }
redirect('list.php');
