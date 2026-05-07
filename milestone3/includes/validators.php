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

function validate_ward(array $in): array {
    $errors = [];
    [$name, $e1] = v_str($in['WardName']    ?? null, 'WardName', 50);                              if ($e1) $errors['WardName'] = $e1;
    [$sp,   $e2] = v_fk ($in['SpecialtyID'] ?? null, 'SpecialtyID', 'SPECIALTY', 'SpecialtyID');  if ($e2) $errors['SpecialtyID'] = $e2;
    return [['WardName' => $name, 'SpecialtyID' => $sp], $errors];
}

function validate_bed(array $in): array {
    $errors = [];
    [$no,   $e1] = v_int($in['BedNo']    ?? null, 'BedNo');                          if ($e1) $errors['BedNo'] = $e1;
    [$ward, $e2] = v_fk ($in['WardName'] ?? null, 'WardName', 'WARD', 'WardName');   if ($e2) $errors['WardName'] = $e2;
    return [['BedNo' => $no, 'WardName' => $ward], $errors];
}

function validate_care_unit(array $in): array {
    $errors = [];
    [$no,   $e1] = v_int($in['CareUnitNo']       ?? null, 'CareUnitNo');                                 if ($e1) $errors['CareUnitNo'] = $e1;
    [$ward, $e2] = v_fk ($in['WardName']         ?? null, 'WardName', 'WARD', 'WardName');               if ($e2) $errors['WardName'] = $e2;
    [$head, $e3] = v_fk ($in['HeadNurseStaffNo'] ?? null, 'HeadNurseStaffNo', 'NURSE', 'StaffNo', false); if ($e3) $errors['HeadNurseStaffNo'] = $e3;
    return [['CareUnitNo' => $no, 'WardName' => $ward, 'HeadNurseStaffNo' => $head], $errors];
}

function validate_consultant(array $in): array {
    $errors = [];
    [$id, $e1] = v_int($in['StaffNo']     ?? null, 'StaffNo');                                       if ($e1) $errors['StaffNo'] = $e1;
    [$fn, $e2] = v_str($in['FName']       ?? null, 'FName', 50);                                     if ($e2) $errors['FName'] = $e2;
    [$ln, $e3] = v_str($in['LName']       ?? null, 'LName', 50);                                     if ($e3) $errors['LName'] = $e3;
    [$sp, $e4] = v_fk ($in['SpecialtyID'] ?? null, 'SpecialtyID', 'SPECIALTY', 'SpecialtyID');       if ($e4) $errors['SpecialtyID'] = $e4;
    return [['StaffNo' => $id, 'FName' => $fn, 'LName' => $ln, 'SpecialtyID' => $sp], $errors];
}

function validate_doctor(array $in): array {
    $errors = [];
    [$id,  $e1] = v_int($in['StaffNo']           ?? null, 'StaffNo');                                      if ($e1) $errors['StaffNo'] = $e1;
    [$fn,  $e2] = v_str($in['FName']             ?? null, 'FName', 50);                                    if ($e2) $errors['FName'] = $e2;
    [$ln,  $e3] = v_str($in['LName']             ?? null, 'LName', 50);                                    if ($e3) $errors['LName'] = $e3;
    [$pos, $e4] = v_in ($in['Position']          ?? null, 'Position', ['s','jh','sh','ar','r']);           if ($e4) $errors['Position'] = $e4;
    [$cs,  $e5] = v_fk ($in['ConsultantStaffNo'] ?? null, 'ConsultantStaffNo', 'CONSULTANT', 'StaffNo');   if ($e5) $errors['ConsultantStaffNo'] = $e5;
    [$dj,  $e6] = v_date($in['DateJoinedTeam']   ?? null, 'DateJoinedTeam', false);                        if ($e6) $errors['DateJoinedTeam'] = $e6;
    return [['StaffNo' => $id, 'FName' => $fn, 'LName' => $ln, 'Position' => $pos,
             'ConsultantStaffNo' => $cs, 'DateJoinedTeam' => $dj], $errors];
}

function validate_nurse(array $in): array {
    $errors = [];
    [$id,  $e1] = v_int($in['StaffNo']    ?? null, 'StaffNo');                                                 if ($e1) $errors['StaffNo'] = $e1;
    [$fn,  $e2] = v_str($in['FName']      ?? null, 'FName', 50);                                               if ($e2) $errors['FName'] = $e2;
    [$ln,  $e3] = v_str($in['LName']      ?? null, 'LName', 50);                                               if ($e3) $errors['LName'] = $e3;
    [$pos, $e4] = v_in ($in['Position']   ?? null, 'Position', ['day_sister','night_sister','staff_nurse','non_registered']); if ($e4) $errors['Position'] = $e4;
    [$wd,  $e5] = v_fk ($in['WardName']   ?? null, 'WardName', 'WARD', 'WardName');                            if ($e5) $errors['WardName'] = $e5;
    [$cu,  $e6] = v_fk ($in['CareUnitNo'] ?? null, 'CareUnitNo', 'CARE_UNIT', 'CareUnitNo');                   if ($e6) $errors['CareUnitNo'] = $e6;
    if (!$e5 && !$e6) {
        $stmt = db()->prepare("SELECT WardName FROM CARE_UNIT WHERE CareUnitNo = ?");
        $stmt->execute([$cu]);
        $r = $stmt->fetch();
        if ($r && $r['WardName'] !== $wd) {
            $errors['CareUnitNo'] = 'Care unit does not belong to the selected ward';
        }
    }
    return [['StaffNo' => $id, 'FName' => $fn, 'LName' => $ln, 'Position' => $pos, 'WardName' => $wd, 'CareUnitNo' => $cu], $errors];
}
