<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

function h(mixed $v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function as_date(mixed $v): ?string {
    if ($v === null || $v === '') return null;
    if ($v instanceof DateTimeInterface) return $v->format('Y-m-d');
    return substr((string)$v, 0, 10);
}

function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
}

function require_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo 'Method not allowed';
        exit;
    }
}

function flash_set(string $msg, string $kind = 'success'): void {
    $_SESSION['_flash'] = ['msg' => $msg, 'kind' => $kind];
}

function flash_pop(): ?array {
    $f = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);
    return $f;
}

function friendly_db_error(PDOException $e): string {
    $m = $e->getMessage();
    if (stripos($m, 'REFERENCE') !== false || stripos($m, 'FOREIGN KEY') !== false) {
        return 'Cannot complete: this record is referenced by another (foreign-key constraint).';
    }
    if (stripos($m, 'PRIMARY KEY') !== false || stripos($m, 'duplicate') !== false) {
        return 'Cannot complete: a record with this key already exists.';
    }
    if (stripos($m, 'CHECK') !== false) {
        return 'Cannot complete: a value violates a check constraint.';
    }
    return 'Database error: ' . $m;
}

/** Render doctor / nurse position codes as human-readable labels. Falls back to the raw value. */
function position_label(?string $code): string {
    if ($code === null || $code === '') return '';
    static $map = [
        // Doctor positions
        's'              => 'Student',
        'jh'             => 'Junior Houseman',
        'sh'             => 'Senior Houseman',
        'ar'             => 'Assistant Registrar',
        'r'              => 'Registrar',
        // Nurse positions
        'day_sister'     => 'Day Sister',
        'night_sister'   => 'Night Sister',
        'staff_nurse'    => 'Staff Nurse',
        'non_registered' => 'Non-Registered Nurse',
        // Consultant role label (Q12 emits the literal 'consultant')
        'consultant'     => 'Consultant',
    ];
    return $map[$code] ?? ucwords(str_replace('_', ' ', $code));
}

function fetch_options(string $sql, array $params = []): array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function select_field(string $name, array $options, mixed $current = null, bool $allow_blank = false): string {
    $out = '<select name="' . h($name) . '" id="' . h($name) . '">';
    if ($allow_blank) $out .= '<option value="">— none —</option>';
    foreach ($options as $o) {
        $val = $o[0]; $lbl = $o[1];
        $sel = ((string)$current === (string)$val) ? ' selected' : '';
        $out .= '<option value="' . h($val) . '"' . $sel . '>' . h($lbl) . '</option>';
    }
    return $out . '</select>';
}
