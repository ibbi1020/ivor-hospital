<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_post();
$st = $_POST['staff']         ?? null;
$fd = $_POST['from']          ?? null;
$po = $_POST['position']      ?? null;
$es = $_POST['establishment'] ?? null;
if ($st === null || $fd === null || $po === null || $es === null) { http_response_code(400); echo 'Missing keys'; exit; }
try {
    $stmt = db()->prepare("DELETE FROM DOCTOR_PREV_EXPERIENCE WHERE StaffNo = ? AND FromDate = ? AND Position = ? AND Establishment = ?");
    $stmt->execute([$st, $fd, $po, $es]);
    flash_set('Prev experience deleted.');
} catch (PDOException $e) { flash_set(friendly_db_error($e), 'error'); }
redirect('list.php');
