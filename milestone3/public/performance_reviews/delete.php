<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_post();
$cs = $_POST['consultant']  ?? null;
$dr = $_POST['doctor']      ?? null;
$rd = $_POST['review_date'] ?? null;
if ($cs === null || $dr === null || $rd === null) { http_response_code(400); echo 'Missing keys'; exit; }
try {
    $stmt = db()->prepare("DELETE FROM PERFORMANCE_REVIEW WHERE ConsultantStaffNo = ? AND DoctorStaffNo = ? AND ReviewDate = ?");
    $stmt->execute([$cs, $dr, $rd]);
    flash_set('Review deleted.');
} catch (PDOException $e) { flash_set(friendly_db_error($e), 'error'); }
redirect('list.php');
