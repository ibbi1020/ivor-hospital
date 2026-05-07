<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function v_int(mixed $raw, string $field, bool $required = true): array {
    if ($raw === null || $raw === '') {
        return $required ? [null, "$field is required"] : [null, null];
    }
    if (!ctype_digit(ltrim((string)$raw, '-'))) return [null, "$field must be an integer"];
    return [(int)$raw, null];
}

function v_str(mixed $raw, string $field, int $max, bool $required = true): array {
    $s = trim((string)($raw ?? ''));
    if ($s === '') return $required ? [null, "$field is required"] : ['', null];
    if (mb_strlen($s) > $max) return [null, "$field must be ≤ $max characters"];
    return [$s, null];
}

function v_date(mixed $raw, string $field, bool $required = true): array {
    if ($raw === null || $raw === '') {
        return $required ? [null, "$field is required"] : [null, null];
    }
    $d = DateTime::createFromFormat('Y-m-d', (string)$raw);
    if (!$d || $d->format('Y-m-d') !== $raw) return [null, "$field must be YYYY-MM-DD"];
    return [(string)$raw, null];
}

function v_in(mixed $raw, string $field, array $allowed, bool $required = true): array {
    if ($raw === null || $raw === '') {
        return $required ? [null, "$field is required"] : [null, null];
    }
    if (!in_array($raw, $allowed, true)) return [null, "$field must be one of: " . implode(', ', $allowed)];
    return [(string)$raw, null];
}

function v_fk(mixed $raw, string $field, string $table, string $key_col, bool $required = true): array {
    if ($raw === null || $raw === '') {
        return $required ? [null, "$field is required"] : [null, null];
    }
    $stmt = db()->prepare("SELECT 1 FROM $table WHERE $key_col = ?");
    $stmt->execute([$raw]);
    if (!$stmt->fetch()) return [null, "$field references a non-existent record"];
    return [$raw, null];
}

function validate_specialty(array $in): array {
    $errors = [];
    [$id,   $e1] = v_int($in['SpecialtyID']   ?? null, 'SpecialtyID');   if ($e1) $errors['SpecialtyID']   = $e1;
    [$name, $e2] = v_str($in['SpecialtyName'] ?? null, 'SpecialtyName', 100); if ($e2) $errors['SpecialtyName'] = $e2;
    return [['SpecialtyID' => $id, 'SpecialtyName' => $name], $errors];
}

function validate_complaint(array $in): array {
    $errors = [];
    [$id,   $e1] = v_int($in['ComplaintID']   ?? null, 'ComplaintID');         if ($e1) $errors['ComplaintID'] = $e1;
    [$name, $e2] = v_str($in['ComplaintName'] ?? null, 'ComplaintName', 100);  if ($e2) $errors['ComplaintName'] = $e2;
    return [['ComplaintID' => $id, 'ComplaintName' => $name], $errors];
}

function validate_treatment(array $in): array {
    $errors = [];
    [$id,   $e1] = v_int($in['TreatmentID']          ?? null, 'TreatmentID');                  if ($e1) $errors['TreatmentID'] = $e1;
    [$desc, $e2] = v_str($in['TreatmentDescription'] ?? null, 'TreatmentDescription', 200);    if ($e2) $errors['TreatmentDescription'] = $e2;
    return [['TreatmentID' => $id, 'TreatmentDescription' => $desc], $errors];
}
