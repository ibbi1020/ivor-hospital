<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_post();
$id = $_POST['id'] ?? null;
if ($id === null) { http_response_code(400); echo 'Missing id'; exit; }
try {
    $stmt = db()->prepare("DELETE FROM SPECIALTY WHERE SpecialtyID = ?");
    $stmt->execute([$id]);
    flash_set('Specialty deleted.');
} catch (PDOException $e) { flash_set(friendly_db_error($e), 'error'); }
redirect('list.php');
