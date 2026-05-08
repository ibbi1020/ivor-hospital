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

function validate_patient(array $in): array {
    $errors = [];
    [$id,  $e1] = v_int($in['PatientNo']     ?? null, 'PatientNo');                                            if ($e1) $errors['PatientNo'] = $e1;
    [$fn,  $e2] = v_str($in['FName']         ?? null, 'FName', 50);                                            if ($e2) $errors['FName'] = $e2;
    [$ln,  $e3] = v_str($in['LName']         ?? null, 'LName', 50);                                            if ($e3) $errors['LName'] = $e3;
    [$dob, $e4] = v_date($in['DOB']          ?? null, 'DOB');                                                  if ($e4) $errors['DOB'] = $e4;
    [$ad,  $e5] = v_str($in['Address']       ?? null, 'Address', 200);                                         if ($e5) $errors['Address'] = $e5;
    [$wd,  $e6] = v_fk ($in['WardName']      ?? null, 'WardName', 'WARD', 'WardName');                         if ($e6) $errors['WardName'] = $e6;
    [$cu,  $e7] = v_fk ($in['CareUnitNo']    ?? null, 'CareUnitNo', 'CARE_UNIT', 'CareUnitNo');                if ($e7) $errors['CareUnitNo'] = $e7;
    [$bd,  $e8] = v_fk ($in['BedNo']         ?? null, 'BedNo', 'BED', 'BedNo', false);                         if ($e8) $errors['BedNo'] = $e8;
    [$dr,  $e9] = v_fk ($in['DoctorStaffNo'] ?? null, 'DoctorStaffNo', 'DOCTOR', 'StaffNo');                   if ($e9) $errors['DoctorStaffNo'] = $e9;
    [$da,  $e10]= v_date($in['DateAdmitted'] ?? null, 'DateAdmitted', false);                                  if ($e10) $errors['DateAdmitted'] = $e10;

    if (!$e6 && !$e7) {
        $stmt = db()->prepare("SELECT WardName FROM CARE_UNIT WHERE CareUnitNo = ?");
        $stmt->execute([$cu]);
        $r = $stmt->fetch();
        if ($r && $r['WardName'] !== $wd) {
            $errors['CareUnitNo'] = 'Care unit must belong to the selected ward';
        }
    }
    if (!$e6 && !$e8 && $bd) {
        $stmt = db()->prepare("SELECT WardName FROM BED WHERE BedNo = ?");
        $stmt->execute([$bd]);
        $r = $stmt->fetch();
        if ($r && $r['WardName'] !== $wd) {
            $errors['BedNo'] = 'Bed must be on the selected ward';
        }
    }

    $today = date('Y-m-d');
    if (!$e4 && $dob > $today) {
        $errors['DOB'] = 'DOB cannot be in the future';
    }
    if (!$e10 && $da !== null && $da > $today) {
        $errors['DateAdmitted'] = 'Date Admitted cannot be in the future';
    }
    if (!$e4 && !$e10 && $da !== null && $da < $dob) {
        $errors['DateAdmitted'] = 'Date Admitted cannot be before DOB';
    }

    return [['PatientNo' => $id, 'FName' => $fn, 'LName' => $ln, 'DOB' => $dob, 'Address' => $ad,
             'WardName' => $wd, 'CareUnitNo' => $cu, 'BedNo' => $bd, 'DoctorStaffNo' => $dr,
             'DateAdmitted' => $da], $errors];
}

function validate_patient_complaint(array $in): array {
    $errors = [];
    [$pn, $e1] = v_fk($in['PatientNo']   ?? null, 'PatientNo',   'PATIENT',   'PatientNo');   if ($e1) $errors['PatientNo'] = $e1;
    [$cid,$e2] = v_fk($in['ComplaintID'] ?? null, 'ComplaintID', 'COMPLAINT', 'ComplaintID'); if ($e2) $errors['ComplaintID'] = $e2;
    return [['PatientNo' => $pn, 'ComplaintID' => $cid], $errors];
}

function validate_treatment_record(array $in, bool $require_treatment_no = false): array {
    $errors = [];
    [$pn,  $e1] = v_int($in['PatientNo']     ?? null, 'PatientNo');                                       if ($e1) $errors['PatientNo'] = $e1;
    [$cid, $e2] = v_int($in['ComplaintID']   ?? null, 'ComplaintID');                                     if ($e2) $errors['ComplaintID'] = $e2;
    [$tn,  $e3] = v_int($in['TreatmentNo']   ?? null, 'TreatmentNo', $require_treatment_no);              if ($e3) $errors['TreatmentNo'] = $e3;
    [$td,  $e4] = v_date($in['TreatmentDate']?? null, 'TreatmentDate');                                   if ($e4) $errors['TreatmentDate'] = $e4;
    [$tid, $e5] = v_fk ($in['TreatmentID']   ?? null, 'TreatmentID', 'TREATMENT', 'TreatmentID');         if ($e5) $errors['TreatmentID'] = $e5;
    [$dr,  $e6] = v_fk ($in['DoctorStaffNo'] ?? null, 'DoctorStaffNo', 'DOCTOR', 'StaffNo');              if ($e6) $errors['DoctorStaffNo'] = $e6;

    if (!$e1 && !$e2) {
        $stmt = db()->prepare("SELECT 1 FROM PATIENT_COMPLAINT WHERE PatientNo = ? AND ComplaintID = ?");
        $stmt->execute([$pn, $cid]);
        if (!$stmt->fetch()) {
            $errors['ComplaintID'] = 'This patient does not have this complaint registered';
        }
    }
    return [['PatientNo'=>$pn, 'ComplaintID'=>$cid, 'TreatmentNo'=>$tn, 'TreatmentDate'=>$td,
             'TreatmentID'=>$tid, 'DoctorStaffNo'=>$dr], $errors];
}

function validate_performance_review(array $in): array {
    $errors = [];
    [$cs, $e1] = v_fk ($in['ConsultantStaffNo'] ?? null, 'ConsultantStaffNo', 'CONSULTANT', 'StaffNo'); if ($e1) $errors['ConsultantStaffNo'] = $e1;
    [$dr, $e2] = v_fk ($in['DoctorStaffNo']     ?? null, 'DoctorStaffNo', 'DOCTOR', 'StaffNo');         if ($e2) $errors['DoctorStaffNo'] = $e2;
    [$rd, $e3] = v_date($in['ReviewDate']       ?? null, 'ReviewDate');                                  if ($e3) $errors['ReviewDate'] = $e3;
    [$g,  $e4] = v_in ($in['Grade']             ?? null, 'Grade', ['A','B','C','D','F']);               if ($e4) $errors['Grade'] = $e4;

    if (!$e1 && !$e2) {
        $stmt = db()->prepare("SELECT ConsultantStaffNo FROM DOCTOR WHERE StaffNo = ?");
        $stmt->execute([$dr]);
        $r = $stmt->fetch();
        if ($r && (int)$r['ConsultantStaffNo'] !== (int)$cs) {
            $errors['DoctorStaffNo'] = "Doctor is not on this consultant's team";
        }
    }
    return [['ConsultantStaffNo'=>$cs, 'DoctorStaffNo'=>$dr, 'ReviewDate'=>$rd, 'Grade'=>$g], $errors];
}

function validate_prev_experience(array $in): array {
    $errors = [];
    [$st,  $e1] = v_fk ($in['StaffNo']       ?? null, 'StaffNo', 'DOCTOR', 'StaffNo');         if ($e1) $errors['StaffNo'] = $e1;
    [$fd,  $e2] = v_date($in['FromDate']     ?? null, 'FromDate');                              if ($e2) $errors['FromDate'] = $e2;
    [$td,  $e3] = v_date($in['ToDate']       ?? null, 'ToDate');                                if ($e3) $errors['ToDate'] = $e3;
    [$pos, $e4] = v_str($in['Position']      ?? null, 'Position', 50);                          if ($e4) $errors['Position'] = $e4;
    [$est, $e5] = v_str($in['Establishment'] ?? null, 'Establishment', 100);                    if ($e5) $errors['Establishment'] = $e5;
    if (!$e2 && !$e3 && $fd > $td) $errors['ToDate'] = 'ToDate must be ≥ FromDate';
    return [['StaffNo'=>$st, 'FromDate'=>$fd, 'ToDate'=>$td, 'Position'=>$pos, 'Establishment'=>$est], $errors];
}
