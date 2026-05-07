# Milestone 3 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver a PHP + SQL Server CRUD/forms/reports web application for the IVOR Hospital DB by 2026-05-10, runnable on both macOS (ARM64) and Windows.

**Architecture:** PHP `php -S` dev server, PDO with cross-platform driver selection (`dblib` on Mac/Linux via FreeTDS, `sqlsrv` on Windows) chosen by `DB_DRIVER` env var. Folder-per-entity layout under `milestone3/public/`, shared `includes/` for db/header/footer/helpers/validators, hand-written CSS (~100 lines), no auth. Sits on top of the existing milestone-2 SQL Edge Docker container; M3 introduces a small additive schema migration (DateAdmitted, DateJoinedTeam, DOCTOR_PREV_EXPERIENCE).

**Tech Stack:** PHP 8.x, PDO (dblib + sqlsrv drivers), Azure SQL Edge or SQL Server Express, Python 3 + pymssql for migration runner, plain HTML, hand-written CSS.

**Spec:** `docs/superpowers/specs/2026-05-07-milestone3-design.md`

---

## Pre-flight check

Before starting Task 1, verify the environment:

- [ ] **Verify M2 DB is reachable**

```bash
docker ps | grep sql                      # SQL Edge container running
python -c "import pymssql; c=pymssql.connect(server='localhost', port=1433, user='SA', password='IvorHospital2026!', database='IVORHospital'); print(list(c.cursor().execute('SELECT COUNT(*) FROM PATIENT').fetchall()))"
```
Expected: `[(30,)]`

- [ ] **Verify PHP available**

```bash
php --version
```
Expected: PHP 8.x output. If missing on macOS: `brew install php freetds`.

- [ ] **Verify FreeTDS / pdo_dblib loaded**

```bash
php -m | grep -i 'pdo_dblib\|sqlsrv'
```
Expected (Mac): `pdo_dblib`. Expected (Windows): `pdo_sqlsrv` and `sqlsrv`.

If `pdo_dblib` missing on macOS Homebrew PHP: `pecl install pdo_dblib` may be needed, or `brew install php@8.3 freetds` and restart shell.

---

## Patterns Appendix — Entity CRUD Template

Every standard-PK entity in tasks 8–17 follows this five-file template. Each entity-specific task lists only the table/columns/joins/validators that differ. The full template code is here.

For an entity called `<E>` with table `<TABLE>`, primary key column `<PK>`, columns `<col1, col2, ...>`, and FK references `<FK1 → REF1, ...>`:

### Template `list.php`

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("/* entity-specific SELECT with display joins */")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>{Entity Plural}</h1>
<p><a class="btn" href="new.php">+ New {Entity}</a></p>
<table>
  <thead><tr>{column headers}<th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        {column cells using h($r['col'])}
        <td class="actions">
          <a href="edit.php?id=<?= h($r['<PK>']) ?>">Edit</a>
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete this {entity}?');">
            <input type="hidden" name="id" value="<?= h($r['<PK>']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

### Template `_form.php` (shared partial used by new.php and edit.php)

```php
<?php /* receives $row (empty array on new), $errors (array), $action ('new'|'edit'), $fk_options (array) */ ?>
<form method="post">
  {for each field, render <label> + input/select with value="<?= h($row['col'] ?? '') ?>" and an inline error span if isset($errors['col'])}
  <button type="submit" class="btn">Save</button>
  <a class="btn-secondary" href="list.php">Cancel</a>
</form>
```

### Template `new.php`

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$row = []; $errors = []; $action = 'new';
// Load FK option lists for selects
$fk_options = [/* entity-specific */];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_<entity>($_POST);
    if (!$errors) {
        try {
            $stmt = db()->prepare("INSERT INTO <TABLE> (...) VALUES (...)");
            $stmt->execute([/* bound params */]);
            flash_set('Created.');
            redirect('list.php');
        } catch (PDOException $e) {
            $errors['_'] = friendly_db_error($e);
        }
    }
}

require __DIR__ . '/../../includes/header.php';
?>
<h1>New {Entity}</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

### Template `edit.php`

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$id = $_GET['id'] ?? $_POST['id'] ?? null;
if ($id === null) { http_response_code(400); echo 'Missing id'; exit; }

$action = 'edit'; $errors = [];
$fk_options = [/* entity-specific */];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_<entity>($_POST);
    $row['<PK>'] = $id;  // PK comes from URL, not form
    if (!$errors) {
        try {
            $stmt = db()->prepare("UPDATE <TABLE> SET col1=?, col2=? WHERE <PK>=?");
            $stmt->execute([$row['col1'], $row['col2'], $id]);
            flash_set('Updated.');
            redirect('list.php');
        } catch (PDOException $e) {
            $errors['_'] = friendly_db_error($e);
        }
    }
} else {
    $stmt = db()->prepare("SELECT * FROM <TABLE> WHERE <PK> = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); echo '{Entity} not found'; exit; }
}

require __DIR__ . '/../../includes/header.php';
?>
<h1>Edit {Entity}</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

### Template `delete.php`

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_post();
$id = $_POST['id'] ?? null;
if ($id === null) { http_response_code(400); echo 'Missing id'; exit; }
try {
    $stmt = db()->prepare("DELETE FROM <TABLE> WHERE <PK> = ?");
    $stmt->execute([$id]);
    flash_set('Deleted.');
} catch (PDOException $e) {
    flash_set('Cannot delete: ' . friendly_db_error($e), 'error');
}
redirect('list.php');
```

---

## Task 1: Initialize git + project skeleton

**Files:**
- Create: `/Users/ibraheenfarooq/Uni/DB Lab/Final Project/.gitignore`
- Create: `/Users/ibraheenfarooq/Uni/DB Lab/Final Project/milestone3/` (folder)
- Create: `/Users/ibraheenfarooq/Uni/DB Lab/Final Project/milestone3/config/.env.example`
- Create: `/Users/ibraheenfarooq/Uni/DB Lab/Final Project/milestone3/README.md` (scaffold)

- [ ] **Step 1: Initialize git repo**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
git init -b main
```
Expected: `Initialized empty Git repository ...`

- [ ] **Step 2: Write `.gitignore`**

```
.DS_Store
.env
milestone3/.env
*.log
__pycache__/
.idea/
.vscode/
```

- [ ] **Step 3: Create folder skeleton**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
mkdir -p milestone3/{config,includes}
mkdir -p milestone3/public/{assets,reports}
for e in specialties wards beds care_units nurses consultants doctors patients complaints treatments patient_complaints treatment_records performance_reviews prev_experience; do
  mkdir -p milestone3/public/$e
done
```

- [ ] **Step 4: Write `milestone3/config/.env.example`**

```
# Copy to .env and edit per machine.
# DB_DRIVER: dblib (Mac/Linux via FreeTDS) or sqlsrv (Windows)
DB_DRIVER=dblib
DB_HOST=localhost
DB_PORT=1433
DB_NAME=IVORHospital
DB_USER=SA
DB_PASS=IvorHospital2026!
```

- [ ] **Step 5: Write `milestone3/README.md` (scaffold — final content in Task 34)**

```markdown
# IVOR Hospital — Milestone 3 (Frontend + Backend)

PHP CRUD app + 3 forms + 12 reports against the M2 SQL Server schema.

See `docs/superpowers/specs/2026-05-07-milestone3-design.md` for the full design.

## Quick start (macOS)

```bash
brew install php freetds
docker start ivor-sql-edge
cp milestone3/config/.env.example milestone3/.env
python milestone2/run_scripts.py            # if not already run
python milestone3/run_schema_additions.py
php -S localhost:8000 -t milestone3/public
```

Open http://localhost:8000

## Quick start (Windows)

See "Cross-platform Setup" section below.
```

- [ ] **Step 6: Initial commit**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
git add .gitignore milestone3/
git commit -m "feat(m3): initialize milestone 3 skeleton"
```

Expected: clean commit, files listed.

---

## Task 2: Schema additions migration

**Files:**
- Create: `milestone3/00_schema_additions.sql`
- Create: `milestone3/00_seed_additions.sql`
- Create: `milestone3/run_schema_additions.py`

- [ ] **Step 1: Write `milestone3/00_schema_additions.sql`** (idempotent additive ALTERs)

```sql
USE IVORHospital;
GO

-- 1. Patient.DateAdmitted
IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_NAME = 'PATIENT' AND COLUMN_NAME = 'DateAdmitted'
)
    ALTER TABLE PATIENT ADD DateAdmitted DATE NULL;
GO

-- 2. Doctor.DateJoinedTeam
IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_NAME = 'DOCTOR' AND COLUMN_NAME = 'DateJoinedTeam'
)
    ALTER TABLE DOCTOR ADD DateJoinedTeam DATE NULL;
GO

-- 3. DOCTOR_PREV_EXPERIENCE
IF NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = 'DOCTOR_PREV_EXPERIENCE'
)
    CREATE TABLE DOCTOR_PREV_EXPERIENCE (
        StaffNo       INT          NOT NULL,
        FromDate      DATE         NOT NULL,
        ToDate        DATE         NOT NULL,
        Position      VARCHAR(50)  NOT NULL,
        Establishment VARCHAR(100) NOT NULL,
        CONSTRAINT PK_DocPrevExp PRIMARY KEY (StaffNo, FromDate, Position, Establishment),
        CONSTRAINT FK_DocPrevExp_Doctor FOREIGN KEY (StaffNo) REFERENCES DOCTOR(StaffNo),
        CONSTRAINT CK_DocPrevExp_Dates CHECK (FromDate <= ToDate)
    );
GO
```

- [ ] **Step 2: Write `milestone3/00_seed_additions.sql`** (idempotent backfill)

```sql
USE IVORHospital;
GO

-- Backfill PATIENT.DateAdmitted: first treatment date for that patient minus 2 days,
-- or 2026-01-01 for patients with no treatments yet.
UPDATE PATIENT SET DateAdmitted = COALESCE(
    (SELECT DATEADD(day, -2, MIN(TreatmentDate))
       FROM TREATMENT_RECORD WHERE TREATMENT_RECORD.PatientNo = PATIENT.PatientNo),
    '2026-01-01'
)
WHERE DateAdmitted IS NULL;
GO

-- Backfill DOCTOR.DateJoinedTeam: deterministic offset by StaffNo (so the values are stable)
UPDATE DOCTOR SET DateJoinedTeam = DATEADD(month, -((StaffNo - 300) * 3), '2026-01-01')
WHERE DateJoinedTeam IS NULL;
GO

-- Seed prev experience: 2 plausible rows per doctor (only insert if absent)
INSERT INTO DOCTOR_PREV_EXPERIENCE (StaffNo, FromDate, ToDate, Position, Establishment)
SELECT d.StaffNo, '2020-07-01', '2022-06-30', 's', 'Aga Khan University Hospital'
FROM DOCTOR d
WHERE NOT EXISTS (
    SELECT 1 FROM DOCTOR_PREV_EXPERIENCE x
    WHERE x.StaffNo = d.StaffNo AND x.FromDate = '2020-07-01' AND x.Position = 's'
      AND x.Establishment = 'Aga Khan University Hospital'
);
GO

INSERT INTO DOCTOR_PREV_EXPERIENCE (StaffNo, FromDate, ToDate, Position, Establishment)
SELECT d.StaffNo, '2022-07-01', '2024-06-30', 'jh', 'Shaukat Khanum Memorial'
FROM DOCTOR d
WHERE NOT EXISTS (
    SELECT 1 FROM DOCTOR_PREV_EXPERIENCE x
    WHERE x.StaffNo = d.StaffNo AND x.FromDate = '2022-07-01' AND x.Position = 'jh'
      AND x.Establishment = 'Shaukat Khanum Memorial'
);
GO
```

- [ ] **Step 3: Write `milestone3/run_schema_additions.py`**

```python
"""Run M3 schema additions + seed against Docker SQL Edge."""
import pymssql, re, sys

CONN = dict(server='localhost', port=1433, user='SA',
            password='IvorHospital2026!', tds_version='7.4')

SCRIPTS = ['milestone3/00_schema_additions.sql',
           'milestone3/00_seed_additions.sql']


def split_batches(sql: str) -> list[str]:
    return [b.strip() for b in re.split(r'^\s*GO\s*$', sql, flags=re.M | re.I) if b.strip()]


def run(path: str) -> None:
    print(f'\n== {path} ==')
    with open(path, encoding='utf-8') as f:
        sql = f.read()
    conn = pymssql.connect(**CONN, autocommit=True)
    cur = conn.cursor()
    for i, batch in enumerate(split_batches(sql), 1):
        try:
            cur.execute(batch)
        except pymssql.Error as e:
            print(f'  [ERROR] batch {i}: {e}'); sys.exit(1)
    conn.close()
    print('  ok')


for s in SCRIPTS:
    run(s)

print('\nM3 schema additions applied.')
```

- [ ] **Step 4: Run the migration**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
python milestone3/run_schema_additions.py
```
Expected: two `ok` lines, then `M3 schema additions applied.`

- [ ] **Step 5: Verify**

```bash
python -c "
import pymssql
c = pymssql.connect(server='localhost', port=1433, user='SA', password='IvorHospital2026!', database='IVORHospital')
cur = c.cursor()
cur.execute('SELECT COUNT(*) FROM PATIENT WHERE DateAdmitted IS NOT NULL'); print('patients with DateAdmitted:', cur.fetchone()[0])
cur.execute('SELECT COUNT(*) FROM DOCTOR WHERE DateJoinedTeam IS NOT NULL'); print('doctors with DateJoinedTeam:', cur.fetchone()[0])
cur.execute('SELECT COUNT(*) FROM DOCTOR_PREV_EXPERIENCE'); print('prev-exp rows:', cur.fetchone()[0])
"
```
Expected: 30, 12, 24.

- [ ] **Step 6: Verify idempotency by running again**

```bash
python milestone3/run_schema_additions.py
```
Expected: no errors, same `ok` output.

- [ ] **Step 7: Commit**

```bash
git add milestone3/00_schema_additions.sql milestone3/00_seed_additions.sql milestone3/run_schema_additions.py
git commit -m "feat(m3): add idempotent schema additions migration"
```

---

## Task 3: PDO factory (`includes/db.php`)

**Files:**
- Create: `milestone3/includes/db.php`

- [ ] **Step 1: Write `milestone3/includes/db.php`**

```php
<?php
declare(strict_types=1);

function load_env(): void {
    static $loaded = false;
    if ($loaded) return;
    $env = __DIR__ . '/../.env';
    if (is_file($env)) {
        foreach (file($env, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (str_starts_with(trim($line), '#')) continue;
            if (!str_contains($line, '=')) continue;
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k); $v = trim($v);
            if (getenv($k) === false) putenv("$k=$v");
        }
    }
    $loaded = true;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    load_env();

    $driver = getenv('DB_DRIVER') ?: (PHP_OS_FAMILY === 'Windows' ? 'sqlsrv' : 'dblib');
    $host = getenv('DB_HOST') ?: 'localhost';
    $port = getenv('DB_PORT') ?: '1433';
    $name = getenv('DB_NAME') ?: 'IVORHospital';
    $user = getenv('DB_USER') ?: 'SA';
    $pass = getenv('DB_PASS') ?: 'IvorHospital2026!';

    $dsn = $driver === 'sqlsrv'
        ? "sqlsrv:Server=$host,$port;Database=$name;TrustServerCertificate=yes"
        : "dblib:host=$host:$port;dbname=$name;charset=UTF-8";

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}
```

- [ ] **Step 2: Smoke-test the connection**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
cp milestone3/config/.env.example milestone3/.env
php -r "require 'milestone3/includes/db.php'; \$r = db()->query('SELECT COUNT(*) AS n FROM PATIENT')->fetch(); echo 'patients: ' . \$r['n'] . PHP_EOL;"
```
Expected: `patients: 30`

If "could not find driver": `pdo_dblib` not installed. Install via `pecl install pdo_dblib` or use a PHP build that includes it (`brew install php@8.3`).

- [ ] **Step 3: Commit**

```bash
git add milestone3/includes/db.php
git commit -m "feat(m3): cross-platform PDO factory"
```

---

## Task 4: Helpers (`includes/helpers.php`)

**Files:**
- Create: `milestone3/includes/helpers.php`

- [ ] **Step 1: Write `milestone3/includes/helpers.php`**

```php
<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

function h(mixed $v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function as_date(mixed $v): ?string {
    if ($v === null || $v === '') return null;
    if ($v instanceof DateTimeInterface) return $v->format('Y-m-d');
    return substr((string)$v, 0, 10);  // dblib returns "YYYY-MM-DD HH:MM:SS.000"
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

function fetch_options(string $sql, array $params = []): array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Render a <select> from a list of [value, label] rows. */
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
```

- [ ] **Step 2: Smoke-test helpers**

```bash
php -r "require 'milestone3/includes/helpers.php'; echo h('<x>'), PHP_EOL; echo as_date('2026-01-05 00:00:00.000'), PHP_EOL;"
```
Expected: `&lt;x&gt;` then `2026-01-05`

- [ ] **Step 3: Commit**

```bash
git add milestone3/includes/helpers.php
git commit -m "feat(m3): shared helpers (h, as_date, redirect, flash, friendly_db_error)"
```

---

## Task 5: Validators scaffolding (`includes/validators.php`)

**Files:**
- Create: `milestone3/includes/validators.php`

- [ ] **Step 1: Write `milestone3/includes/validators.php`** (initially holds shared helpers + the first validator; subsequent entity tasks append their own validators here)

```php
<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/** Returns [value-or-null, error-or-null]. */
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

/** Confirm a referenced row exists in the named table. */
function v_fk(mixed $raw, string $field, string $table, string $key_col, bool $required = true): array {
    if ($raw === null || $raw === '') {
        return $required ? [null, "$field is required"] : [null, null];
    }
    $stmt = db()->prepare("SELECT 1 FROM $table WHERE $key_col = ?");
    $stmt->execute([$raw]);
    if (!$stmt->fetch()) return [null, "$field references a non-existent record"];
    return [$raw, null];
}

// Per-entity validators are appended here as each entity task is completed.
// Each returns [array $cleaned, array $errors].
```

- [ ] **Step 2: Smoke-test the helpers**

```bash
php -r "require 'milestone3/includes/validators.php'; var_export(v_int('42','x')); var_export(v_int('','x')); var_export(v_date('2026-13-01','d'));"
```
Expected: `[42, null]`, `[null, 'x is required']`, `[null, 'd must be YYYY-MM-DD']`

- [ ] **Step 3: Commit**

```bash
git add milestone3/includes/validators.php
git commit -m "feat(m3): validator scaffolding (v_int, v_str, v_date, v_in, v_fk)"
```

---

## Task 6: Layout shell (`header.php`, `footer.php`, `style.css`)

**Files:**
- Create: `milestone3/includes/header.php`
- Create: `milestone3/includes/footer.php`
- Create: `milestone3/public/assets/style.css`

- [ ] **Step 1: Write `milestone3/includes/header.php`**

```php
<?php require_once __DIR__ . '/helpers.php'; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>IVOR Hospital</title>
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header class="topnav">
  <a class="brand" href="/index.php">IVOR Hospital</a>
  <nav>
    <details><summary>Entities</summary>
      <a href="/specialties/list.php">Specialties</a>
      <a href="/wards/list.php">Wards</a>
      <a href="/beds/list.php">Beds</a>
      <a href="/care_units/list.php">Care Units</a>
      <a href="/nurses/list.php">Nurses</a>
      <a href="/consultants/list.php">Consultants</a>
      <a href="/doctors/list.php">Doctors</a>
      <a href="/patients/list.php">Patients</a>
      <a href="/complaints/list.php">Complaints</a>
      <a href="/treatments/list.php">Treatments</a>
      <a href="/patient_complaints/list.php">Patient-Complaints</a>
      <a href="/treatment_records/list.php">Treatment Records</a>
      <a href="/performance_reviews/list.php">Performance Reviews</a>
      <a href="/prev_experience/list.php">Prev Experience</a>
    </details>
    <details><summary>Forms</summary>
      <a href="/patients/list.php">Patient Record</a>
      <a href="/wards/list.php">Ward Record</a>
      <a href="/doctors/list.php">Consultant Team Record</a>
    </details>
    <details><summary>Reports</summary>
      <a href="/reports/q01_consultant_teams.php">Q1 Consultant Teams</a>
      <a href="/reports/q02_ward_overview.php">Q2 Ward Overview</a>
      <a href="/reports/q03_patient_complaints_treatments.php">Q3 Patient Complaints/Treatments</a>
      <a href="/reports/q04_jh_patients_carenurse.php">Q4 JH Patients/Care Nurse</a>
      <a href="/reports/q05_unique_specialty_consultants.php">Q5 Unique-Specialty Consultants</a>
      <a href="/reports/q06_complaint_treatment_doctor_history.php">Q6 Complaint/Treatment/Doctor Hx</a>
      <a href="/reports/q07_patients_multi_complaints.php">Q7 Patients &gt; 1 Complaint</a>
      <a href="/reports/q08_patients_grouped_treatment_complaint.php">Q8 By Treatment/Complaint</a>
      <a href="/reports/q09_doctor_performance_history.php">Q9 Doctor Performance</a>
      <a href="/reports/q10_patient_full_medical.php">Q10 Patient Full Medical</a>
      <a href="/reports/q11_treatments_for_complaint_daterange.php">Q11 Treatments by Date</a>
      <a href="/reports/q12_position_counts.php">Q12 Position Counts</a>
    </details>
  </nav>
</header>
<main>
<?php $f = flash_pop(); if ($f): ?>
  <div class="flash flash-<?= h($f['kind']) ?>"><?= h($f['msg']) ?></div>
<?php endif ?>
```

- [ ] **Step 2: Write `milestone3/includes/footer.php`**

```php
</main>
<footer class="bottom"><small>IVOR Paine Memorial Hospital — CS204 Milestone 3</small></footer>
</body></html>
```

- [ ] **Step 3: Write `milestone3/public/assets/style.css`**

```css
* { box-sizing: border-box; }
html, body { margin: 0; font: 14px/1.45 -apple-system, "Segoe UI", system-ui, sans-serif; color: #222; background: #f7f8fa; }
.topnav { background: #163a5f; color: #fff; padding: 8px 16px; display: flex; gap: 24px; align-items: center; }
.topnav .brand { color: #fff; text-decoration: none; font-weight: 700; font-size: 18px; }
.topnav nav { display: flex; gap: 16px; }
.topnav details { position: relative; }
.topnav summary { cursor: pointer; list-style: none; padding: 4px 8px; }
.topnav details[open] > div, .topnav details > a { display: block; }
.topnav details a { color: #163a5f; background: #fff; padding: 4px 12px; text-decoration: none; display: block; border-bottom: 1px solid #eee; }
.topnav details[open] a { box-shadow: 0 2px 6px rgba(0,0,0,.1); }
.topnav details > a:first-of-type { margin-top: 4px; }
.topnav details a:hover { background: #e8f0fa; }
main { max-width: 1100px; margin: 24px auto; padding: 0 16px; }
h1 { margin: 0 0 16px; font-size: 22px; }
h2 { margin: 24px 0 8px; font-size: 18px; }
table { width: 100%; border-collapse: collapse; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
th, td { padding: 8px 10px; border-bottom: 1px solid #eee; text-align: left; vertical-align: top; }
th { background: #eef2f7; font-weight: 600; }
tr:hover td { background: #fafbfd; }
form { background: #fff; padding: 16px; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,.06); max-width: 640px; }
form.inline { display: inline; box-shadow: none; padding: 0; background: transparent; }
label { display: block; margin-top: 12px; font-weight: 600; }
input[type=text], input[type=number], input[type=date], select, textarea {
  width: 100%; padding: 6px 8px; border: 1px solid #cfd6df; border-radius: 4px; font: inherit;
}
.btn, button.btn { display: inline-block; background: #163a5f; color: #fff; padding: 8px 14px; border: 0; border-radius: 4px; text-decoration: none; cursor: pointer; }
.btn:hover { background: #1f4f80; }
.btn-secondary { display: inline-block; background: #e3e8ee; color: #163a5f; padding: 8px 14px; border-radius: 4px; text-decoration: none; }
.link-btn { background: none; border: 0; color: #b22; cursor: pointer; padding: 0; text-decoration: underline; font: inherit; }
.actions a { margin-right: 8px; }
.error { color: #b22; font-size: 12px; margin-top: 2px; display: block; }
.error-banner { background: #fde8e8; color: #b22; padding: 10px 14px; border-radius: 4px; margin-bottom: 12px; }
.flash { padding: 10px 14px; border-radius: 4px; margin-bottom: 12px; }
.flash-success { background: #e6f6e9; color: #1f5f2c; }
.flash-error { background: #fde8e8; color: #b22; }
.bottom { text-align: center; color: #888; padding: 24px; }
details.sql { margin-top: 16px; background: #fff; padding: 8px 12px; border-radius: 4px; }
details.sql pre { background: #1f2532; color: #d6e1f0; padding: 12px; border-radius: 4px; overflow-x: auto; }
.kv { display: grid; grid-template-columns: 180px 1fr; gap: 4px 12px; background: #fff; padding: 12px 16px; border-radius: 4px; }
.kv dt { font-weight: 600; color: #555; }
```

- [ ] **Step 4: Commit**

```bash
git add milestone3/includes/header.php milestone3/includes/footer.php milestone3/public/assets/style.css
git commit -m "feat(m3): layout shell + stylesheet"
```

---

## Task 7: Dashboard (`public/index.php`)

**Files:**
- Create: `milestone3/public/index.php`

- [ ] **Step 1: Write `milestone3/public/index.php`**

```php
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
$counts = db()->query("
  SELECT 'patients' AS k, COUNT(*) AS v FROM PATIENT
  UNION ALL SELECT 'doctors',           COUNT(*) FROM DOCTOR
  UNION ALL SELECT 'nurses',            COUNT(*) FROM NURSE
  UNION ALL SELECT 'consultants',       COUNT(*) FROM CONSULTANT
  UNION ALL SELECT 'wards',             COUNT(*) FROM WARD
  UNION ALL SELECT 'treatment records', COUNT(*) FROM TREATMENT_RECORD
")->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h1>Dashboard</h1>
<p>IVOR Paine Memorial Hospital — Database Lab Project (CS204).</p>
<table>
  <thead><tr><th>Entity</th><th>Rows</th></tr></thead>
  <tbody>
  <?php foreach ($counts as $r): ?>
    <tr><td><?= h($r['k']) ?></td><td><?= h($r['v']) ?></td></tr>
  <?php endforeach ?>
  </tbody>
</table>

<h2>Quick links</h2>
<ul>
  <li><a href="/patients/list.php">Patients (Form 1: Patient Record via Edit/Detail)</a></li>
  <li><a href="/wards/list.php">Wards (Form 2: Ward Record via Detail)</a></li>
  <li><a href="/doctors/list.php">Doctors (Form 3: Consultant Team Record via Detail)</a></li>
  <li><a href="/reports/q01_consultant_teams.php">Reports →</a></li>
</ul>
<?php require __DIR__ . '/../includes/footer.php'; ?>
```

- [ ] **Step 2: Boot the dev server and smoke-test**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
php -S localhost:8000 -t milestone3/public &
sleep 1
curl -s http://localhost:8000/index.php | head -40
kill %1
```
Expected: HTML output containing "IVOR Hospital" and a table with row counts.

- [ ] **Step 3: Commit**

```bash
git add milestone3/public/index.php
git commit -m "feat(m3): dashboard with row counts and nav"
```

---

## Task 8: SPECIALTIES CRUD (canonical entity template)

This task implements the canonical CRUD pattern in full. Tasks 9–17 use the same shape with table/columns substituted; full code is given in each subsequent task as well — this task is the reference.

**Files:**
- Create: `milestone3/public/specialties/list.php`
- Create: `milestone3/public/specialties/_form.php`
- Create: `milestone3/public/specialties/new.php`
- Create: `milestone3/public/specialties/edit.php`
- Create: `milestone3/public/specialties/delete.php`
- Modify: `milestone3/includes/validators.php` (append `validate_specialty`)

**Schema recap:** `SPECIALTY (SpecialtyID INT PK, SpecialtyName VARCHAR(100))` — no FKs.

- [ ] **Step 1: Append `validate_specialty` to `milestone3/includes/validators.php`**

Append at end of file:

```php

function validate_specialty(array $in): array {
    $errors = [];
    [$id,   $e1] = v_int($in['SpecialtyID']   ?? null, 'SpecialtyID');   if ($e1) $errors['SpecialtyID']   = $e1;
    [$name, $e2] = v_str($in['SpecialtyName'] ?? null, 'SpecialtyName', 100); if ($e2) $errors['SpecialtyName'] = $e2;
    return [['SpecialtyID' => $id, 'SpecialtyName' => $name], $errors];
}
```

- [ ] **Step 2: Write `milestone3/public/specialties/list.php`**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("SELECT SpecialtyID, SpecialtyName FROM SPECIALTY ORDER BY SpecialtyID")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Specialties</h1>
<p><a class="btn" href="new.php">+ New Specialty</a></p>
<table>
  <thead><tr><th>ID</th><th>Name</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['SpecialtyID']) ?></td>
        <td><?= h($r['SpecialtyName']) ?></td>
        <td class="actions">
          <a href="edit.php?id=<?= h($r['SpecialtyID']) ?>">Edit</a>
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="id" value="<?= h($r['SpecialtyID']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 3: Write `milestone3/public/specialties/_form.php`**

```php
<form method="post">
  <label>Specialty ID
    <input type="number" name="SpecialtyID" value="<?= h($row['SpecialtyID'] ?? '') ?>" <?= $action === 'edit' ? 'readonly' : '' ?> required>
    <?php if (!empty($errors['SpecialtyID'])): ?><span class="error"><?= h($errors['SpecialtyID']) ?></span><?php endif ?>
  </label>
  <label>Specialty Name
    <input type="text" name="SpecialtyName" maxlength="100" value="<?= h($row['SpecialtyName'] ?? '') ?>" required>
    <?php if (!empty($errors['SpecialtyName'])): ?><span class="error"><?= h($errors['SpecialtyName']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;">
    <button class="btn">Save</button>
    <a class="btn-secondary" href="list.php">Cancel</a>
  </p>
</form>
```

- [ ] **Step 4: Write `milestone3/public/specialties/new.php`**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$row = []; $errors = []; $action = 'new';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_specialty($_POST);
    if (!$errors) {
        try {
            $stmt = db()->prepare("INSERT INTO SPECIALTY (SpecialtyID, SpecialtyName) VALUES (?, ?)");
            $stmt->execute([$row['SpecialtyID'], $row['SpecialtyName']]);
            flash_set('Specialty created.');
            redirect('list.php');
        } catch (PDOException $e) { $errors['_'] = friendly_db_error($e); }
    }
}
require __DIR__ . '/../../includes/header.php'; ?>
<h1>New Specialty</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 5: Write `milestone3/public/specialties/edit.php`**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$id = $_GET['id'] ?? $_POST['SpecialtyID'] ?? null;
if ($id === null) { http_response_code(400); echo 'Missing id'; exit; }
$action = 'edit'; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_specialty($_POST);
    $row['SpecialtyID'] = (int)$id;
    if (!$errors) {
        try {
            $stmt = db()->prepare("UPDATE SPECIALTY SET SpecialtyName = ? WHERE SpecialtyID = ?");
            $stmt->execute([$row['SpecialtyName'], $id]);
            flash_set('Specialty updated.');
            redirect('list.php');
        } catch (PDOException $e) { $errors['_'] = friendly_db_error($e); }
    }
} else {
    $stmt = db()->prepare("SELECT * FROM SPECIALTY WHERE SpecialtyID = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); echo 'Specialty not found'; exit; }
}
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Edit Specialty</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 6: Write `milestone3/public/specialties/delete.php`**

```php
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
```

- [ ] **Step 7: Smoke-test**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
php -S localhost:8000 -t milestone3/public &
sleep 1
curl -s http://localhost:8000/specialties/list.php | grep -c '<tr>'
# expect at least 6 (header + 5 specialty rows)
curl -s -o /dev/null -w '%{http_code}' http://localhost:8000/specialties/new.php
echo
curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000/specialties/edit.php?id=1"
echo
kill %1
```
Expected: row count ≥ 6, HTTP 200 for new.php and edit.php.

- [ ] **Step 8: Commit**

```bash
git add milestone3/includes/validators.php milestone3/public/specialties/
git commit -m "feat(m3): specialties CRUD (canonical pattern)"
```

---

## How to apply the template for tasks 9–19

For tasks 9–19, copy the file shapes from Task 8's `specialties/` folder, substituting:
1. The table name (`SPECIALTY` → `<TABLE>`)
2. The PK column (`SpecialtyID` → `<PK>`)
3. The list-page SELECT (entity-specific, often with display joins)
4. The form fields (entity-specific HTML in `_form.php`)
5. The validator function (added to `includes/validators.php`)
6. The INSERT/UPDATE column lists (entity-specific)

Each task below provides exactly those substitutions. The boilerplate (`require_once`, `header/footer`, `redirect`, `flash`, `try/catch`, `require_post`) is identical to Task 8 and not re-printed. The engineer uses Task 8's files as a starting copy and edits the entity-specific bits.

---

## Task 9: COMPLAINTS + TREATMENTS CRUD

**Files (per entity, mirroring `specialties/`):**
- Create: `milestone3/public/complaints/{list,_form,new,edit,delete}.php`
- Create: `milestone3/public/treatments/{list,_form,new,edit,delete}.php`
- Modify: `milestone3/includes/validators.php` (append two validators)

**Schema recap:**
- `COMPLAINT (ComplaintID INT PK, ComplaintName VARCHAR(100))`
- `TREATMENT (TreatmentID INT PK, TreatmentDescription VARCHAR(200))`

- [ ] **Step 1: Append validators to `includes/validators.php`**

```php

function validate_complaint(array $in): array {
    $errors = [];
    [$id,   $e1] = v_int($in['ComplaintID']   ?? null, 'ComplaintID');         if ($e1) $errors['ComplaintID'] = $e1;
    [$name, $e2] = v_str($in['ComplaintName'] ?? null, 'ComplaintName', 100);  if ($e2) $errors['ComplaintName'] = $e2;
    return [['ComplaintID' => $id, 'ComplaintName' => $name], $errors];
}

function validate_treatment(array $in): array {
    $errors = [];
    [$id,   $e1] = v_int($in['TreatmentID']          ?? null, 'TreatmentID');                 if ($e1) $errors['TreatmentID'] = $e1;
    [$desc, $e2] = v_str($in['TreatmentDescription'] ?? null, 'TreatmentDescription', 200);  if ($e2) $errors['TreatmentDescription'] = $e2;
    return [['TreatmentID' => $id, 'TreatmentDescription' => $desc], $errors];
}
```

- [ ] **Step 2: Build `complaints/` files**

Copy `specialties/list.php` to `complaints/list.php` and substitute:
- SELECT: `SELECT ComplaintID, ComplaintName FROM COMPLAINT ORDER BY ComplaintID`
- Header row: `<th>ID</th><th>Name</th>`
- Body cells: `<?= h($r['ComplaintID']) ?>`, `<?= h($r['ComplaintName']) ?>`
- Edit/delete URLs: `id=<?= h($r['ComplaintID']) ?>`

Copy `specialties/_form.php` to `complaints/_form.php` with field name pairs `ComplaintID` / `ComplaintName` (max 100).

Copy `specialties/new.php` to `complaints/new.php` and substitute:
- `validate_specialty` → `validate_complaint`
- INSERT: `INSERT INTO COMPLAINT (ComplaintID, ComplaintName) VALUES (?, ?)` with `[$row['ComplaintID'], $row['ComplaintName']]`

Copy `specialties/edit.php` to `complaints/edit.php` and substitute:
- `$_POST['SpecialtyID']` → `$_POST['ComplaintID']`
- `validate_specialty` → `validate_complaint`
- UPDATE: `UPDATE COMPLAINT SET ComplaintName = ? WHERE ComplaintID = ?` with `[$row['ComplaintName'], $id]`
- SELECT for prefill: `SELECT * FROM COMPLAINT WHERE ComplaintID = ?`

Copy `specialties/delete.php` to `complaints/delete.php` and substitute:
- `DELETE FROM COMPLAINT WHERE ComplaintID = ?`

- [ ] **Step 3: Build `treatments/` files** (same pattern as Step 2)

Substitutions for `treatments/`:
- SELECT: `SELECT TreatmentID, TreatmentDescription FROM TREATMENT ORDER BY TreatmentID`
- Field names: `TreatmentID` (int), `TreatmentDescription` (str max 200)
- INSERT: `INSERT INTO TREATMENT (TreatmentID, TreatmentDescription) VALUES (?, ?)`
- UPDATE: `UPDATE TREATMENT SET TreatmentDescription = ? WHERE TreatmentID = ?`
- DELETE: `DELETE FROM TREATMENT WHERE TreatmentID = ?`
- Validator: `validate_treatment`

- [ ] **Step 4: Smoke-test**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
php -S localhost:8000 -t milestone3/public &
sleep 1
for path in /complaints/list.php /complaints/new.php /complaints/edit.php?id=1 /treatments/list.php /treatments/new.php /treatments/edit.php?id=1; do
  code=$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${path}")
  echo "$code  $path"
done
kill %1
```
Expected: all `200`.

- [ ] **Step 5: Commit**

```bash
git add milestone3/includes/validators.php milestone3/public/complaints/ milestone3/public/treatments/
git commit -m "feat(m3): complaints + treatments CRUD"
```

---

## Task 10: WARDS + BEDS CRUD (each has one FK)

**Files:**
- Create: `milestone3/public/wards/{list,_form,new,edit,delete}.php` *(detail.php deferred to Task 21)*
- Create: `milestone3/public/beds/{list,_form,new,edit,delete}.php`
- Modify: `milestone3/includes/validators.php` (append two validators)

**Schema recap:**
- `WARD (WardName VARCHAR(50) PK, SpecialtyID INT FK→SPECIALTY)`
- `BED  (BedNo INT PK, WardName VARCHAR(50) FK→WARD)`

- [ ] **Step 1: Append validators**

```php

function validate_ward(array $in): array {
    $errors = [];
    [$name, $e1] = v_str($in['WardName']    ?? null, 'WardName', 50);          if ($e1) $errors['WardName'] = $e1;
    [$sp,   $e2] = v_fk ($in['SpecialtyID'] ?? null, 'SpecialtyID', 'SPECIALTY', 'SpecialtyID'); if ($e2) $errors['SpecialtyID'] = $e2;
    return [['WardName' => $name, 'SpecialtyID' => $sp], $errors];
}

function validate_bed(array $in): array {
    $errors = [];
    [$no,   $e1] = v_int($in['BedNo']    ?? null, 'BedNo');                          if ($e1) $errors['BedNo'] = $e1;
    [$ward, $e2] = v_fk ($in['WardName'] ?? null, 'WardName', 'WARD', 'WardName');   if ($e2) $errors['WardName'] = $e2;
    return [['BedNo' => $no, 'WardName' => $ward], $errors];
}
```

- [ ] **Step 2: Write `wards/list.php`**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("
  SELECT w.WardName, w.SpecialtyID, s.SpecialtyName
  FROM WARD w JOIN SPECIALTY s ON s.SpecialtyID = w.SpecialtyID
  ORDER BY w.WardName")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Wards</h1>
<p><a class="btn" href="new.php">+ New Ward</a></p>
<table>
  <thead><tr><th>Ward Name</th><th>Specialty</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['WardName']) ?></td>
        <td><?= h($r['SpecialtyName']) ?></td>
        <td class="actions">
          <a href="detail.php?ward=<?= h(rawurlencode($r['WardName'])) ?>">View</a>
          <a href="edit.php?id=<?= h(rawurlencode($r['WardName'])) ?>">Edit</a>
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="id" value="<?= h($r['WardName']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 3: Write `wards/_form.php`**

```php
<?php
$specialties = fetch_options("SELECT SpecialtyID, SpecialtyName FROM SPECIALTY ORDER BY SpecialtyName");
$opts = array_map(fn($r) => [$r['SpecialtyID'], $r['SpecialtyName']], $specialties);
?>
<form method="post">
  <label>Ward Name
    <input type="text" name="WardName" maxlength="50" value="<?= h($row['WardName'] ?? '') ?>" <?= $action === 'edit' ? 'readonly' : '' ?> required>
    <?php if (!empty($errors['WardName'])): ?><span class="error"><?= h($errors['WardName']) ?></span><?php endif ?>
  </label>
  <label>Specialty
    <?= select_field('SpecialtyID', $opts, $row['SpecialtyID'] ?? null) ?>
    <?php if (!empty($errors['SpecialtyID'])): ?><span class="error"><?= h($errors['SpecialtyID']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
```

- [ ] **Step 4: Write `wards/new.php`**

Same shape as `specialties/new.php`, with:
- Validator call: `validate_ward($_POST)`
- INSERT: `INSERT INTO WARD (WardName, SpecialtyID) VALUES (?, ?)` with `[$row['WardName'], $row['SpecialtyID']]`

- [ ] **Step 5: Write `wards/edit.php`**

Read PK from URL: `$id = $_GET['id'] ?? $_POST['WardName'] ?? null;`
- Validator: `validate_ward`
- UPDATE: `UPDATE WARD SET SpecialtyID = ? WHERE WardName = ?` with `[$row['SpecialtyID'], $id]`
- Prefill SELECT: `SELECT * FROM WARD WHERE WardName = ?`

- [ ] **Step 6: Write `wards/delete.php`**

`DELETE FROM WARD WHERE WardName = ?`

- [ ] **Step 7: Build `beds/` files (same pattern)**

`beds/list.php` SELECT:
```sql
SELECT BedNo, WardName FROM BED ORDER BY BedNo
```
Columns shown: `BedNo`, `WardName`.

`beds/_form.php`: `BedNo` (int, readonly on edit), `WardName` `<select>` populated from `SELECT WardName FROM WARD ORDER BY WardName` with options `[WardName, WardName]`.

`beds/new.php`: `INSERT INTO BED (BedNo, WardName) VALUES (?, ?)`
`beds/edit.php`: `UPDATE BED SET WardName = ? WHERE BedNo = ?`
`beds/delete.php`: `DELETE FROM BED WHERE BedNo = ?`

- [ ] **Step 8: Smoke-test**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
for path in /wards/list.php /wards/new.php "/wards/edit.php?id=Ortho%20Ward%20A" /beds/list.php /beds/new.php /beds/edit.php?id=101; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${path}")  $path"
done
kill %1
```
Expected: all `200`.

- [ ] **Step 9: Commit**

```bash
git add milestone3/includes/validators.php milestone3/public/wards/ milestone3/public/beds/
git commit -m "feat(m3): wards + beds CRUD"
```

---

## Task 11: CARE_UNITS CRUD

**Files:**
- Create: `milestone3/public/care_units/{list,_form,new,edit,delete}.php`
- Modify: `milestone3/includes/validators.php`

**Schema recap:** `CARE_UNIT (CareUnitNo INT PK, WardName VARCHAR(50) FK→WARD, HeadNurseStaffNo INT NULL FK→NURSE)`

Note: `HeadNurseStaffNo` is **nullable** (was deferred during initial seed). Form must allow blank.

- [ ] **Step 1: Append `validate_care_unit`**

```php

function validate_care_unit(array $in): array {
    $errors = [];
    [$no,   $e1] = v_int($in['CareUnitNo']       ?? null, 'CareUnitNo');                              if ($e1) $errors['CareUnitNo'] = $e1;
    [$ward, $e2] = v_fk ($in['WardName']         ?? null, 'WardName', 'WARD', 'WardName');            if ($e2) $errors['WardName'] = $e2;
    [$head, $e3] = v_fk ($in['HeadNurseStaffNo'] ?? null, 'HeadNurseStaffNo', 'NURSE', 'StaffNo', false); if ($e3) $errors['HeadNurseStaffNo'] = $e3;
    return [['CareUnitNo' => $no, 'WardName' => $ward, 'HeadNurseStaffNo' => $head], $errors];
}
```

- [ ] **Step 2: `care_units/list.php` SELECT**

```sql
SELECT cu.CareUnitNo, cu.WardName, cu.HeadNurseStaffNo,
       n.FName + ' ' + n.LName AS HeadNurseName
FROM CARE_UNIT cu
LEFT JOIN NURSE n ON n.StaffNo = cu.HeadNurseStaffNo
ORDER BY cu.CareUnitNo
```
Columns shown: `CareUnitNo`, `WardName`, `HeadNurseName` (or "—" when null).

- [ ] **Step 3: `care_units/_form.php`** — fields:
- `CareUnitNo` (int, readonly on edit)
- `WardName` (`<select>` from `SELECT WardName FROM WARD ORDER BY WardName`)
- `HeadNurseStaffNo` (`<select>` from `SELECT StaffNo, FName + ' ' + LName + ' (' + Position + ')' AS L FROM NURSE ORDER BY StaffNo`, with **`allow_blank=true`** since the FK is nullable)

- [ ] **Step 4: `care_units/new.php` INSERT**

```sql
INSERT INTO CARE_UNIT (CareUnitNo, WardName, HeadNurseStaffNo) VALUES (?, ?, ?)
```
Bound params: `[$row['CareUnitNo'], $row['WardName'], $row['HeadNurseStaffNo'] ?: null]` (cast empty string to null).

- [ ] **Step 5: `care_units/edit.php` UPDATE**

```sql
UPDATE CARE_UNIT SET WardName = ?, HeadNurseStaffNo = ? WHERE CareUnitNo = ?
```
Bound params: `[$row['WardName'], $row['HeadNurseStaffNo'] ?: null, $id]`.

- [ ] **Step 6: `care_units/delete.php`**: `DELETE FROM CARE_UNIT WHERE CareUnitNo = ?`

- [ ] **Step 7: Smoke-test**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
for p in /care_units/list.php /care_units/new.php /care_units/edit.php?id=1; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${p}")  $p"
done
kill %1
```
Expected: all `200`.

- [ ] **Step 8: Commit**

```bash
git add milestone3/includes/validators.php milestone3/public/care_units/
git commit -m "feat(m3): care_units CRUD with nullable head nurse FK"
```

---

## Task 12: CONSULTANTS CRUD

**Files:**
- Create: `milestone3/public/consultants/{list,_form,new,edit,delete}.php`
- Modify: `milestone3/includes/validators.php`

**Schema recap:** `CONSULTANT (StaffNo INT PK, FName VARCHAR(50), LName VARCHAR(50), SpecialtyID INT FK→SPECIALTY)`

- [ ] **Step 1: Append validator**

```php

function validate_consultant(array $in): array {
    $errors = [];
    [$id, $e1] = v_int($in['StaffNo']     ?? null, 'StaffNo');     if ($e1) $errors['StaffNo'] = $e1;
    [$fn, $e2] = v_str($in['FName']       ?? null, 'FName', 50);   if ($e2) $errors['FName'] = $e2;
    [$ln, $e3] = v_str($in['LName']       ?? null, 'LName', 50);   if ($e3) $errors['LName'] = $e3;
    [$sp, $e4] = v_fk ($in['SpecialtyID'] ?? null, 'SpecialtyID', 'SPECIALTY', 'SpecialtyID'); if ($e4) $errors['SpecialtyID'] = $e4;
    return [['StaffNo' => $id, 'FName' => $fn, 'LName' => $ln, 'SpecialtyID' => $sp], $errors];
}
```

- [ ] **Step 2: `consultants/list.php` SELECT**

```sql
SELECT c.StaffNo, c.FName, c.LName, s.SpecialtyName
FROM CONSULTANT c JOIN SPECIALTY s ON s.SpecialtyID = c.SpecialtyID
ORDER BY c.StaffNo
```

- [ ] **Step 3: `_form.php` fields**
- `StaffNo` (int, readonly on edit)
- `FName` (str 50)
- `LName` (str 50)
- `SpecialtyID` (`<select>` from `SELECT SpecialtyID, SpecialtyName FROM SPECIALTY ORDER BY SpecialtyName`)

- [ ] **Step 4: SQL for new/edit/delete**

```sql
INSERT INTO CONSULTANT (StaffNo, FName, LName, SpecialtyID) VALUES (?, ?, ?, ?)
UPDATE CONSULTANT SET FName = ?, LName = ?, SpecialtyID = ? WHERE StaffNo = ?
DELETE FROM CONSULTANT WHERE StaffNo = ?
```

- [ ] **Step 5: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
for p in /consultants/list.php /consultants/new.php /consultants/edit.php?id=101; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${p}")  $p"
done
kill %1
git add milestone3/includes/validators.php milestone3/public/consultants/
git commit -m "feat(m3): consultants CRUD"
```

---

## Task 13: DOCTORS CRUD (with `DateJoinedTeam`)

**Files:**
- Create: `milestone3/public/doctors/{list,_form,new,edit,delete}.php` *(detail.php deferred to Task 22)*
- Modify: `milestone3/includes/validators.php`

**Schema recap:** `DOCTOR (StaffNo INT PK, FName VARCHAR(50), LName VARCHAR(50), Position VARCHAR(5) CHECK IN('s','jh','sh','ar','r'), ConsultantStaffNo INT FK→CONSULTANT, DateJoinedTeam DATE NULL)`

- [ ] **Step 1: Append validator**

```php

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
```

- [ ] **Step 2: `doctors/list.php` SELECT**

```sql
SELECT d.StaffNo, d.FName, d.LName, d.Position,
       c.FName + ' ' + c.LName AS ConsultantName,
       d.DateJoinedTeam
FROM DOCTOR d JOIN CONSULTANT c ON c.StaffNo = d.ConsultantStaffNo
ORDER BY d.StaffNo
```
Render `DateJoinedTeam` via `as_date($r['DateJoinedTeam'])`.
Add a "View" link → `detail.php?id=<StaffNo>` (detail.php is added in Task 22; the link target may 404 until then — that's fine).

- [ ] **Step 3: `_form.php` fields**
- `StaffNo` (int, readonly on edit)
- `FName`, `LName` (str 50)
- `Position` `<select>` with options `[['s','student'], ['jh','junior houseman'], ['sh','senior houseman'], ['ar','assistant registrar'], ['r','registrar']]`
- `ConsultantStaffNo` `<select>` from `SELECT StaffNo, FName + ' ' + LName AS L FROM CONSULTANT ORDER BY StaffNo`
- `DateJoinedTeam` `<input type="date">` (optional)

- [ ] **Step 4: SQL for new/edit/delete**

```sql
INSERT INTO DOCTOR (StaffNo, FName, LName, Position, ConsultantStaffNo, DateJoinedTeam)
VALUES (?, ?, ?, ?, ?, ?)
UPDATE DOCTOR
   SET FName=?, LName=?, Position=?, ConsultantStaffNo=?, DateJoinedTeam=?
 WHERE StaffNo=?
DELETE FROM DOCTOR WHERE StaffNo = ?
```
Bound `DateJoinedTeam` value: `$row['DateJoinedTeam'] ?: null`.

- [ ] **Step 5: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
for p in /doctors/list.php /doctors/new.php /doctors/edit.php?id=301; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${p}")  $p"
done
kill %1
git add milestone3/includes/validators.php milestone3/public/doctors/
git commit -m "feat(m3): doctors CRUD with DateJoinedTeam"
```

---

## Task 14: NURSES CRUD

**Files:**
- Create: `milestone3/public/nurses/{list,_form,new,edit,delete}.php`
- Modify: `milestone3/includes/validators.php`

**Schema recap:** `NURSE (StaffNo INT PK, FName, LName, Position VARCHAR(20) CHECK IN('day_sister','night_sister','staff_nurse','non_registered'), WardName FK→WARD, CareUnitNo FK→CARE_UNIT)`

- [ ] **Step 1: Append validator**

```php

function validate_nurse(array $in): array {
    $errors = [];
    [$id,  $e1] = v_int($in['StaffNo']    ?? null, 'StaffNo');                                                 if ($e1) $errors['StaffNo'] = $e1;
    [$fn,  $e2] = v_str($in['FName']      ?? null, 'FName', 50);                                               if ($e2) $errors['FName'] = $e2;
    [$ln,  $e3] = v_str($in['LName']      ?? null, 'LName', 50);                                               if ($e3) $errors['LName'] = $e3;
    [$pos, $e4] = v_in ($in['Position']   ?? null, 'Position', ['day_sister','night_sister','staff_nurse','non_registered']); if ($e4) $errors['Position'] = $e4;
    [$wd,  $e5] = v_fk ($in['WardName']   ?? null, 'WardName', 'WARD', 'WardName');                            if ($e5) $errors['WardName'] = $e5;
    [$cu,  $e6] = v_fk ($in['CareUnitNo'] ?? null, 'CareUnitNo', 'CARE_UNIT', 'CareUnitNo');                   if ($e6) $errors['CareUnitNo'] = $e6;

    // Cross-table consistency: care unit must belong to chosen ward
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
```

- [ ] **Step 2: `nurses/list.php` SELECT**

```sql
SELECT n.StaffNo, n.FName, n.LName, n.Position, n.WardName, n.CareUnitNo
FROM NURSE n
ORDER BY n.StaffNo
```

- [ ] **Step 3: `_form.php` fields**
- `StaffNo` (int, readonly on edit)
- `FName`, `LName` (str 50)
- `Position` `<select>` with the 4 nurse positions
- `WardName` `<select>` from `SELECT WardName FROM WARD ORDER BY WardName` (options `[WardName, WardName]`)
- `CareUnitNo` `<select>` from `SELECT CareUnitNo, WardName FROM CARE_UNIT ORDER BY CareUnitNo` (option label e.g. `"#1 — Ortho Ward A"`)

- [ ] **Step 4: SQL**

```sql
INSERT INTO NURSE (StaffNo, FName, LName, Position, WardName, CareUnitNo) VALUES (?, ?, ?, ?, ?, ?)
UPDATE NURSE SET FName=?, LName=?, Position=?, WardName=?, CareUnitNo=? WHERE StaffNo=?
DELETE FROM NURSE WHERE StaffNo = ?
```

- [ ] **Step 5: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
for p in /nurses/list.php /nurses/new.php /nurses/edit.php?id=201; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${p}")  $p"
done
kill %1
git add milestone3/includes/validators.php milestone3/public/nurses/
git commit -m "feat(m3): nurses CRUD with ward/care-unit consistency check"
```

---

## Task 15: PATIENTS CRUD (multi-FK + cross-table consistency + `DateAdmitted`)

**Files:**
- Create: `milestone3/public/patients/{list,_form,new,edit,delete}.php` *(detail.php deferred to Task 20)*
- Modify: `milestone3/includes/validators.php`

**Schema recap:** `PATIENT (PatientNo PK, FName, LName, DOB DATE, Address VARCHAR(200), WardName FK, CareUnitNo FK, BedNo INT NULL FK, DoctorStaffNo FK, DateAdmitted DATE NULL)`

- [ ] **Step 1: Append validator**

```php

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

    // Spec rule: patient's care unit must belong to patient's ward
    if (!$e6 && !$e7) {
        $stmt = db()->prepare("SELECT WardName FROM CARE_UNIT WHERE CareUnitNo = ?");
        $stmt->execute([$cu]);
        $r = $stmt->fetch();
        if ($r && $r['WardName'] !== $wd) {
            $errors['CareUnitNo'] = 'Care unit must belong to the selected ward';
        }
    }
    // Bed (if given) must be on the same ward
    if (!$e6 && !$e8 && $bd) {
        $stmt = db()->prepare("SELECT WardName FROM BED WHERE BedNo = ?");
        $stmt->execute([$bd]);
        $r = $stmt->fetch();
        if ($r && $r['WardName'] !== $wd) {
            $errors['BedNo'] = 'Bed must be on the selected ward';
        }
    }
    return [['PatientNo' => $id, 'FName' => $fn, 'LName' => $ln, 'DOB' => $dob, 'Address' => $ad,
             'WardName' => $wd, 'CareUnitNo' => $cu, 'BedNo' => $bd, 'DoctorStaffNo' => $dr,
             'DateAdmitted' => $da], $errors];
}
```

- [ ] **Step 2: `patients/list.php` SELECT**

```sql
SELECT p.PatientNo, p.FName, p.LName, p.DOB, p.WardName, p.CareUnitNo, p.BedNo,
       d.FName + ' ' + d.LName AS DoctorName, p.DateAdmitted
FROM PATIENT p
JOIN DOCTOR d ON d.StaffNo = p.DoctorStaffNo
ORDER BY p.PatientNo
```
Render dates via `as_date()`. Add a "View" link → `detail.php?id=<PatientNo>` (created in Task 20).

- [ ] **Step 3: `_form.php` fields**
- `PatientNo` (int, readonly on edit)
- `FName`, `LName` (str 50)
- `DOB` (`<input type="date">` required)
- `Address` (str 200, `<input type="text">`)
- `WardName` `<select>` from `SELECT WardName FROM WARD ORDER BY WardName`
- `CareUnitNo` `<select>` from `SELECT CareUnitNo, WardName FROM CARE_UNIT ORDER BY CareUnitNo` (label `"#1 — Ortho Ward A"`)
- `BedNo` `<select>` with `allow_blank=true` from `SELECT BedNo, WardName FROM BED ORDER BY BedNo`
- `DoctorStaffNo` `<select>` from `SELECT StaffNo, FName + ' ' + LName + ' (' + Position + ')' AS L FROM DOCTOR ORDER BY StaffNo`
- `DateAdmitted` (`<input type="date">` optional)

- [ ] **Step 4: SQL**

```sql
INSERT INTO PATIENT (PatientNo, FName, LName, DOB, Address, WardName, CareUnitNo, BedNo, DoctorStaffNo, DateAdmitted)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
UPDATE PATIENT SET FName=?, LName=?, DOB=?, Address=?, WardName=?, CareUnitNo=?, BedNo=?, DoctorStaffNo=?, DateAdmitted=? WHERE PatientNo=?
DELETE FROM PATIENT WHERE PatientNo = ?
```
For nullable bind: `$row['BedNo'] ?: null`, `$row['DateAdmitted'] ?: null`.

- [ ] **Step 5: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
for p in /patients/list.php /patients/new.php /patients/edit.php?id=1001; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${p}")  $p"
done
kill %1
git add milestone3/includes/validators.php milestone3/public/patients/
git commit -m "feat(m3): patients CRUD with consistency rules + DateAdmitted"
```

---

## Task 16: PATIENT_COMPLAINTS CRUD (junction, no edit)

**Files:**
- Create: `milestone3/public/patient_complaints/{list,_form,new,delete}.php`
- Modify: `milestone3/includes/validators.php`

**Schema recap:** `PATIENT_COMPLAINT (PatientNo PK, ComplaintID PK, FK→PATIENT, FK→COMPLAINT)`. Composite PK; pure junction with no other columns → no `edit.php`.

- [ ] **Step 1: Append validator**

```php

function validate_patient_complaint(array $in): array {
    $errors = [];
    [$pn, $e1] = v_fk($in['PatientNo']   ?? null, 'PatientNo',   'PATIENT',   'PatientNo');   if ($e1) $errors['PatientNo'] = $e1;
    [$cid,$e2] = v_fk($in['ComplaintID'] ?? null, 'ComplaintID', 'COMPLAINT', 'ComplaintID'); if ($e2) $errors['ComplaintID'] = $e2;
    return [['PatientNo' => $pn, 'ComplaintID' => $cid], $errors];
}
```

- [ ] **Step 2: `patient_complaints/list.php`**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
$rows = db()->query("
  SELECT pc.PatientNo, pc.ComplaintID,
         p.FName + ' ' + p.LName AS PatientName,
         c.ComplaintName
  FROM PATIENT_COMPLAINT pc
  JOIN PATIENT p   ON p.PatientNo = pc.PatientNo
  JOIN COMPLAINT c ON c.ComplaintID = pc.ComplaintID
  ORDER BY pc.PatientNo, pc.ComplaintID")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Patient ↔ Complaint links</h1>
<p><a class="btn" href="new.php">+ New link</a></p>
<table>
  <thead><tr><th>Patient</th><th>Complaint</th><th>Actions</th></tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= h($r['PatientNo']) ?> — <?= h($r['PatientName']) ?></td>
        <td><?= h($r['ComplaintID']) ?> — <?= h($r['ComplaintName']) ?></td>
        <td class="actions">
          <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete?');">
            <input type="hidden" name="patient" value="<?= h($r['PatientNo']) ?>">
            <input type="hidden" name="complaint" value="<?= h($r['ComplaintID']) ?>">
            <button class="link-btn">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
  </tbody>
</table>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 3: `patient_complaints/_form.php`**

```php
<?php
$patients   = fetch_options("SELECT PatientNo, FName + ' ' + LName AS L FROM PATIENT ORDER BY PatientNo");
$complaints = fetch_options("SELECT ComplaintID, ComplaintName FROM COMPLAINT ORDER BY ComplaintID");
?>
<form method="post">
  <label>Patient
    <?= select_field('PatientNo', array_map(fn($r)=>[$r['PatientNo'], $r['PatientNo'].' — '.$r['L']], $patients), $row['PatientNo'] ?? null) ?>
    <?php if (!empty($errors['PatientNo'])): ?><span class="error"><?= h($errors['PatientNo']) ?></span><?php endif ?>
  </label>
  <label>Complaint
    <?= select_field('ComplaintID', array_map(fn($r)=>[$r['ComplaintID'], $r['ComplaintID'].' — '.$r['ComplaintName']], $complaints), $row['ComplaintID'] ?? null) ?>
    <?php if (!empty($errors['ComplaintID'])): ?><span class="error"><?= h($errors['ComplaintID']) ?></span><?php endif ?>
  </label>
  <p style="margin-top:16px;"><button class="btn">Save</button> <a class="btn-secondary" href="list.php">Cancel</a></p>
</form>
```

- [ ] **Step 4: `patient_complaints/new.php`**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$row = []; $errors = []; $action = 'new';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_patient_complaint($_POST);
    if (!$errors) {
        try {
            $stmt = db()->prepare("INSERT INTO PATIENT_COMPLAINT (PatientNo, ComplaintID) VALUES (?, ?)");
            $stmt->execute([$row['PatientNo'], $row['ComplaintID']]);
            flash_set('Link created.');
            redirect('list.php');
        } catch (PDOException $e) { $errors['_'] = friendly_db_error($e); }
    }
}
require __DIR__ . '/../../includes/header.php'; ?>
<h1>New Patient–Complaint link</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 5: `patient_complaints/delete.php`**

```php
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
```

- [ ] **Step 6: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
for p in /patient_complaints/list.php /patient_complaints/new.php; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${p}")  $p"
done
kill %1
git add milestone3/includes/validators.php milestone3/public/patient_complaints/
git commit -m "feat(m3): patient_complaints CRUD (junction, no edit)"
```

---

## Task 17: TREATMENT_RECORDS CRUD (composite PK, auto-compute `TreatmentNo`)

**Files:**
- Create: `milestone3/public/treatment_records/{list,_form,new,edit,delete}.php`
- Modify: `milestone3/includes/validators.php`

**Schema recap:** `TREATMENT_RECORD (PatientNo PK, ComplaintID PK, TreatmentNo PK, TreatmentDate DATE, TreatmentID FK, DoctorStaffNo FK)`. PK is `(PatientNo, ComplaintID, TreatmentNo)`. The `(PatientNo, ComplaintID)` part is itself an FK to `PATIENT_COMPLAINT`.

- [ ] **Step 1: Append validator**

```php

function validate_treatment_record(array $in, bool $require_treatment_no = false): array {
    $errors = [];
    [$pn,  $e1] = v_int($in['PatientNo']     ?? null, 'PatientNo');                                       if ($e1) $errors['PatientNo'] = $e1;
    [$cid, $e2] = v_int($in['ComplaintID']   ?? null, 'ComplaintID');                                     if ($e2) $errors['ComplaintID'] = $e2;
    [$tn,  $e3] = v_int($in['TreatmentNo']   ?? null, 'TreatmentNo', $require_treatment_no);              if ($e3) $errors['TreatmentNo'] = $e3;
    [$td,  $e4] = v_date($in['TreatmentDate']?? null, 'TreatmentDate');                                   if ($e4) $errors['TreatmentDate'] = $e4;
    [$tid, $e5] = v_fk ($in['TreatmentID']   ?? null, 'TreatmentID', 'TREATMENT', 'TreatmentID');         if ($e5) $errors['TreatmentID'] = $e5;
    [$dr,  $e6] = v_fk ($in['DoctorStaffNo'] ?? null, 'DoctorStaffNo', 'DOCTOR', 'StaffNo');              if ($e6) $errors['DoctorStaffNo'] = $e6;

    // (PatientNo, ComplaintID) must reference PATIENT_COMPLAINT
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
```

- [ ] **Step 2: `treatment_records/list.php` SELECT**

```sql
SELECT tr.PatientNo, tr.ComplaintID, tr.TreatmentNo, tr.TreatmentDate,
       tr.TreatmentID, tr.DoctorStaffNo,
       p.FName + ' ' + p.LName AS PatientName,
       c.ComplaintName,
       t.TreatmentDescription,
       d.FName + ' ' + d.LName AS DoctorName
FROM TREATMENT_RECORD tr
JOIN PATIENT p   ON p.PatientNo   = tr.PatientNo
JOIN COMPLAINT c ON c.ComplaintID = tr.ComplaintID
JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
JOIN DOCTOR d    ON d.StaffNo     = tr.DoctorStaffNo
ORDER BY tr.PatientNo, tr.ComplaintID, tr.TreatmentNo
```
Edit URL: `edit.php?patient=<PatientNo>&complaint=<ComplaintID>&treatment_no=<TreatmentNo>`. Delete form posts the same three keys.

- [ ] **Step 3: `_form.php` fields**

- `PatientNo` `<select>` from `SELECT PatientNo, FName + ' ' + LName AS L FROM PATIENT ORDER BY PatientNo` (readonly via hidden input on edit; show as plain text)
- `ComplaintID` `<select>` from `SELECT ComplaintID, ComplaintName FROM COMPLAINT ORDER BY ComplaintID` (readonly on edit)
- `TreatmentNo` — **on new: hidden, server auto-computes**; on edit: shown as readonly
- `TreatmentDate` `<input type="date">`
- `TreatmentID` `<select>` from `SELECT TreatmentID, TreatmentDescription FROM TREATMENT ORDER BY TreatmentID`
- `DoctorStaffNo` `<select>` from `SELECT StaffNo, FName + ' ' + LName AS L FROM DOCTOR ORDER BY StaffNo`

- [ ] **Step 4: `treatment_records/new.php`**

```php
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
            // Compute next TreatmentNo for this (Patient, Complaint)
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
```

- [ ] **Step 5: `treatment_records/edit.php`**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/validators.php';

$pn  = $_GET['patient']      ?? $_POST['PatientNo']    ?? null;
$cid = $_GET['complaint']    ?? $_POST['ComplaintID']  ?? null;
$tn  = $_GET['treatment_no'] ?? $_POST['TreatmentNo']  ?? null;
if ($pn===null || $cid===null || $tn===null) { http_response_code(400); echo 'Missing keys'; exit; }
$action = 'edit'; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$row, $errors] = validate_treatment_record($_POST, true);
    if (!$errors) {
        try {
            $stmt = db()->prepare("UPDATE TREATMENT_RECORD SET TreatmentDate = ?, TreatmentID = ?, DoctorStaffNo = ? WHERE PatientNo = ? AND ComplaintID = ? AND TreatmentNo = ?");
            $stmt->execute([$row['TreatmentDate'], $row['TreatmentID'], $row['DoctorStaffNo'], $pn, $cid, $tn]);
            flash_set('Treatment record updated.');
            redirect('list.php');
        } catch (PDOException $e) { $errors['_'] = friendly_db_error($e); }
    }
} else {
    $stmt = db()->prepare("SELECT * FROM TREATMENT_RECORD WHERE PatientNo = ? AND ComplaintID = ? AND TreatmentNo = ?");
    $stmt->execute([$pn, $cid, $tn]);
    $row = $stmt->fetch();
    if (!$row) { http_response_code(404); echo 'Treatment record not found'; exit; }
    $row['TreatmentDate'] = as_date($row['TreatmentDate']);
}
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Edit Treatment Record</h1>
<?php if (!empty($errors['_'])): ?><div class="error-banner"><?= h($errors['_']) ?></div><?php endif ?>
<?php require '_form.php'; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 6: `treatment_records/delete.php`**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_post();
$pn  = $_POST['patient']      ?? null;
$cid = $_POST['complaint']    ?? null;
$tn  = $_POST['treatment_no'] ?? null;
if ($pn===null || $cid===null || $tn===null) { http_response_code(400); echo 'Missing keys'; exit; }
try {
    $stmt = db()->prepare("DELETE FROM TREATMENT_RECORD WHERE PatientNo = ? AND ComplaintID = ? AND TreatmentNo = ?");
    $stmt->execute([$pn, $cid, $tn]);
    flash_set('Treatment record deleted.');
} catch (PDOException $e) { flash_set(friendly_db_error($e), 'error'); }
redirect('list.php');
```

- [ ] **Step 7: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
for p in /treatment_records/list.php /treatment_records/new.php "/treatment_records/edit.php?patient=1001&complaint=1&treatment_no=1"; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${p}")  $p"
done
kill %1
git add milestone3/includes/validators.php milestone3/public/treatment_records/
git commit -m "feat(m3): treatment_records CRUD with auto-computed TreatmentNo"
```

---

## Task 18: PERFORMANCE_REVIEWS CRUD (composite PK)

**Files:**
- Create: `milestone3/public/performance_reviews/{list,_form,new,edit,delete}.php`
- Modify: `milestone3/includes/validators.php`

**Schema recap:** `PERFORMANCE_REVIEW (ConsultantStaffNo PK, DoctorStaffNo PK, ReviewDate PK, Grade VARCHAR(2) CHECK IN('A','B','C','D','F'))`

- [ ] **Step 1: Append validator**

```php

function validate_performance_review(array $in): array {
    $errors = [];
    [$cs, $e1] = v_fk ($in['ConsultantStaffNo'] ?? null, 'ConsultantStaffNo', 'CONSULTANT', 'StaffNo'); if ($e1) $errors['ConsultantStaffNo'] = $e1;
    [$dr, $e2] = v_fk ($in['DoctorStaffNo']     ?? null, 'DoctorStaffNo', 'DOCTOR', 'StaffNo');         if ($e2) $errors['DoctorStaffNo'] = $e2;
    [$rd, $e3] = v_date($in['ReviewDate']       ?? null, 'ReviewDate');                                  if ($e3) $errors['ReviewDate'] = $e3;
    [$g,  $e4] = v_in ($in['Grade']             ?? null, 'Grade', ['A','B','C','D','F']);               if ($e4) $errors['Grade'] = $e4;

    // Doctor must report to the chosen consultant
    if (!$e1 && !$e2) {
        $stmt = db()->prepare("SELECT ConsultantStaffNo FROM DOCTOR WHERE StaffNo = ?");
        $stmt->execute([$dr]);
        $r = $stmt->fetch();
        if ($r && (int)$r['ConsultantStaffNo'] !== (int)$cs) {
            $errors['DoctorStaffNo'] = 'Doctor is not on this consultant\'s team';
        }
    }
    return [['ConsultantStaffNo'=>$cs, 'DoctorStaffNo'=>$dr, 'ReviewDate'=>$rd, 'Grade'=>$g], $errors];
}
```

- [ ] **Step 2: `performance_reviews/list.php` SELECT**

```sql
SELECT pr.ConsultantStaffNo, pr.DoctorStaffNo, pr.ReviewDate, pr.Grade,
       c.FName + ' ' + c.LName AS ConsultantName,
       d.FName + ' ' + d.LName AS DoctorName
FROM PERFORMANCE_REVIEW pr
JOIN CONSULTANT c ON c.StaffNo = pr.ConsultantStaffNo
JOIN DOCTOR d     ON d.StaffNo = pr.DoctorStaffNo
ORDER BY pr.ConsultantStaffNo, pr.DoctorStaffNo, pr.ReviewDate
```
Edit URL: `edit.php?consultant=<X>&doctor=<Y>&review_date=<YYYY-MM-DD>`. Render `ReviewDate` via `as_date`.

- [ ] **Step 3: `_form.php` fields**
- `ConsultantStaffNo` `<select>` from CONSULTANT (readonly on edit)
- `DoctorStaffNo` `<select>` from DOCTOR (readonly on edit)
- `ReviewDate` `<input type="date">` (readonly on edit)
- `Grade` `<select>` with options `[['A','A'],['B','B'],['C','C'],['D','D'],['F','F']]`

- [ ] **Step 4: SQL for new/edit/delete**

```sql
INSERT INTO PERFORMANCE_REVIEW (ConsultantStaffNo, DoctorStaffNo, ReviewDate, Grade) VALUES (?, ?, ?, ?)
UPDATE PERFORMANCE_REVIEW SET Grade = ? WHERE ConsultantStaffNo = ? AND DoctorStaffNo = ? AND ReviewDate = ?
DELETE FROM PERFORMANCE_REVIEW WHERE ConsultantStaffNo = ? AND DoctorStaffNo = ? AND ReviewDate = ?
```

`edit.php` reads keys from `$_GET['consultant'] / ['doctor'] / ['review_date']`.
`delete.php` reads same from `$_POST`.

- [ ] **Step 5: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
for p in /performance_reviews/list.php /performance_reviews/new.php "/performance_reviews/edit.php?consultant=101&doctor=301&review_date=2025-06-30"; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${p}")  $p"
done
kill %1
git add milestone3/includes/validators.php milestone3/public/performance_reviews/
git commit -m "feat(m3): performance_reviews CRUD"
```

---

## Task 19: PREV_EXPERIENCE CRUD (composite PK)

**Files:**
- Create: `milestone3/public/prev_experience/{list,_form,new,delete}.php`
- Modify: `milestone3/includes/validators.php`

**Schema recap:** `DOCTOR_PREV_EXPERIENCE (StaffNo PK, FromDate PK, Position PK, Establishment PK, ToDate)`. Composite PK includes most columns, so editing is awkward — list/new/delete only.

- [ ] **Step 1: Append validator**

```php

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
```

- [ ] **Step 2: `prev_experience/list.php` SELECT**

```sql
SELECT pe.StaffNo, d.FName + ' ' + d.LName AS DoctorName,
       pe.FromDate, pe.ToDate, pe.Position, pe.Establishment
FROM DOCTOR_PREV_EXPERIENCE pe
JOIN DOCTOR d ON d.StaffNo = pe.StaffNo
ORDER BY pe.StaffNo, pe.FromDate
```
Render dates via `as_date()`. Delete form posts all four PK cols.

- [ ] **Step 3: `_form.php` fields**
- `StaffNo` `<select>` from `SELECT StaffNo, FName + ' ' + LName AS L FROM DOCTOR ORDER BY StaffNo`
- `FromDate`, `ToDate` `<input type="date">`
- `Position` `<input type="text" maxlength="50">`
- `Establishment` `<input type="text" maxlength="100">`

- [ ] **Step 4: `new.php` INSERT**

```sql
INSERT INTO DOCTOR_PREV_EXPERIENCE (StaffNo, FromDate, ToDate, Position, Establishment) VALUES (?, ?, ?, ?, ?)
```

- [ ] **Step 5: `delete.php`**

Reads four PK cols from POST: `staff`, `from`, `position`, `establishment`. SQL:
```sql
DELETE FROM DOCTOR_PREV_EXPERIENCE WHERE StaffNo = ? AND FromDate = ? AND Position = ? AND Establishment = ?
```

- [ ] **Step 6: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
for p in /prev_experience/list.php /prev_experience/new.php; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${p}")  $p"
done
kill %1
git add milestone3/includes/validators.php milestone3/public/prev_experience/
git commit -m "feat(m3): prev_experience CRUD"
```

---

## Task 20: Form 1 — Patient Record (`patients/detail.php`)

**Files:**
- Create: `milestone3/public/patients/detail.php`

Maps to the spec's "PATIENT RECORD" form, accessed via `detail.php?id=<PatientNo>`.

- [ ] **Step 1: Write `milestone3/public/patients/detail.php`**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$id = $_GET['id'] ?? null;
if ($id === null) {
    require __DIR__ . '/../../includes/header.php'; ?>
    <h1>Patient Record</h1>
    <form method="get">
      <label>Patient No <input type="number" name="id" required></label>
      <button class="btn" type="submit">Open</button>
    </form>
    <?php require __DIR__ . '/../../includes/footer.php'; exit;
}

$pdo = db();
$s = $pdo->prepare("
  SELECT p.PatientNo, p.FName, p.LName, p.DOB, p.Address, p.DateAdmitted,
         d.StaffNo AS DoctorStaffNo, d.FName + ' ' + d.LName AS DoctorName,
         c.StaffNo AS ConsultantStaffNo, c.FName + ' ' + c.LName AS ConsultantName
  FROM PATIENT p
  JOIN DOCTOR d ON d.StaffNo = p.DoctorStaffNo
  JOIN CONSULTANT c ON c.StaffNo = d.ConsultantStaffNo
  WHERE p.PatientNo = ?");
$s->execute([$id]);
$p = $s->fetch();
if (!$p) { http_response_code(404); echo "Patient $id not found"; exit; }

// Medical history with computed Date Started / Date Ended
$h = $pdo->prepare("
  SELECT tr.ComplaintID, c.ComplaintName,
         tr.TreatmentID, t.TreatmentDescription,
         tr.TreatmentNo, tr.TreatmentDate AS DateStarted,
         tr.DoctorStaffNo, dt.FName + ' ' + dt.LName AS TreatingDoctor,
         (SELECT MIN(tr2.TreatmentDate) FROM TREATMENT_RECORD tr2
            WHERE tr2.PatientNo = tr.PatientNo
              AND tr2.ComplaintID = tr.ComplaintID
              AND tr2.TreatmentNo > tr.TreatmentNo) AS DateEnded
  FROM TREATMENT_RECORD tr
  JOIN COMPLAINT c ON c.ComplaintID = tr.ComplaintID
  JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
  JOIN DOCTOR dt ON dt.StaffNo = tr.DoctorStaffNo
  WHERE tr.PatientNo = ?
  ORDER BY tr.ComplaintID, tr.TreatmentNo");
$h->execute([$id]);
$rows = $h->fetchAll();

require __DIR__ . '/../../includes/header.php'; ?>

<h1>Patient Record</h1>
<dl class="kv">
  <dt>Patient No</dt><dd><?= h($p['PatientNo']) ?></dd>
  <dt>Patient Name</dt><dd><?= h($p['FName'] . ' ' . $p['LName']) ?></dd>
  <dt>Date of Birth</dt><dd><?= h(as_date($p['DOB'])) ?></dd>
  <dt>Address</dt><dd><?= h($p['Address']) ?></dd>
  <dt>Date Admitted</dt><dd><?= h(as_date($p['DateAdmitted']) ?? '—') ?></dd>
  <dt>Doctor No</dt><dd><?= h($p['DoctorStaffNo']) ?></dd>
  <dt>Doctor Name</dt><dd><?= h($p['DoctorName']) ?></dd>
  <dt>Consultant</dt><dd><?= h($p['ConsultantName']) ?> (#<?= h($p['ConsultantStaffNo']) ?>)</dd>
</dl>

<h2>Medical History</h2>
<?php if (!$rows): ?>
  <p><em>No treatments recorded.</em></p>
<?php else: ?>
<table>
  <thead><tr>
    <th>Complaint Code</th><th>Complaint</th>
    <th>Treatment Code</th><th>Treatment</th>
    <th>Doctor</th><th>Date Started</th><th>Date Ended</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['ComplaintID']) ?></td>
      <td><?= h($r['ComplaintName']) ?></td>
      <td><?= h($r['TreatmentID']) ?></td>
      <td><?= h($r['TreatmentDescription']) ?></td>
      <td><?= h($r['TreatingDoctor']) ?></td>
      <td><?= h(as_date($r['DateStarted'])) ?></td>
      <td><?= h(as_date($r['DateEnded']) ?? 'ongoing') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>

<p style="margin-top:16px;"><a class="btn-secondary" href="list.php">← back to list</a></p>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 2: Smoke-test**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000/patients/detail.php?id=1001")  detail 1001"
curl -s "http://localhost:8000/patients/detail.php?id=1001" | grep -c 'Medical History'
echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000/patients/detail.php?id=99999")  detail 99999"
kill %1
```
Expected: `200`, `1`, `404`.

- [ ] **Step 3: Commit**

```bash
git add milestone3/public/patients/detail.php
git commit -m "feat(m3): patient record form (detail.php)"
```

---

## Task 21: Form 2 — Ward Record (`wards/detail.php`)

**Files:**
- Create: `milestone3/public/wards/detail.php`

Accessed via `detail.php?ward=<WardName>` (URL-encoded).

- [ ] **Step 1: Write `milestone3/public/wards/detail.php`**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pdo = db();
$wards = $pdo->query("SELECT WardName FROM WARD ORDER BY WardName")->fetchAll();
$ward = $_GET['ward'] ?? null;

if ($ward === null) {
    require __DIR__ . '/../../includes/header.php'; ?>
    <h1>Ward Record</h1>
    <form method="get">
      <label>Ward Name
        <select name="ward" required>
          <option value="">— choose —</option>
          <?php foreach ($wards as $w): ?>
            <option><?= h($w['WardName']) ?></option>
          <?php endforeach ?>
        </select>
      </label>
      <button class="btn" type="submit">Open</button>
    </form>
    <?php require __DIR__ . '/../../includes/footer.php'; exit;
}

$s = $pdo->prepare("
  SELECT w.WardName, s.SpecialtyName
  FROM WARD w JOIN SPECIALTY s ON s.SpecialtyID = w.SpecialtyID
  WHERE w.WardName = ?");
$s->execute([$ward]);
$w = $s->fetch();
if (!$w) { http_response_code(404); echo "Ward not found"; exit; }

$nurse_q = $pdo->prepare("SELECT StaffNo, FName, LName, Position, CareUnitNo FROM NURSE WHERE WardName = ? ORDER BY Position, StaffNo");
$nurse_q->execute([$ward]);
$nurses = $nurse_q->fetchAll();

$by_pos = ['day_sister'=>[], 'night_sister'=>[], 'staff_nurse'=>[], 'non_registered'=>[]];
foreach ($nurses as $n) $by_pos[$n['Position']][] = $n;

$pat_q = $pdo->prepare("
  SELECT p.PatientNo, p.FName + ' ' + p.LName AS PatientName,
         p.CareUnitNo, p.BedNo,
         c.FName + ' ' + c.LName AS ConsultantName,
         p.DateAdmitted
  FROM PATIENT p
  JOIN DOCTOR d ON d.StaffNo = p.DoctorStaffNo
  JOIN CONSULTANT c ON c.StaffNo = d.ConsultantStaffNo
  WHERE p.WardName = ?
  ORDER BY p.PatientNo");
$pat_q->execute([$ward]);
$patients = $pat_q->fetchAll();

require __DIR__ . '/../../includes/header.php'; ?>

<h1>Ward Record</h1>
<dl class="kv">
  <dt>Ward Name</dt><dd><?= h($w['WardName']) ?></dd>
  <dt>Specialty</dt><dd><?= h($w['SpecialtyName']) ?></dd>
  <dt>Day Sister</dt><dd><?= $by_pos['day_sister'] ? h($by_pos['day_sister'][0]['FName'] . ' ' . $by_pos['day_sister'][0]['LName']) : '—' ?></dd>
  <dt>Night Sister</dt><dd><?= $by_pos['night_sister'] ? h($by_pos['night_sister'][0]['FName'] . ' ' . $by_pos['night_sister'][0]['LName']) : '—' ?></dd>
  <dt>Staff Nurses</dt><dd><?= h(implode(', ', array_map(fn($n) => $n['FName'] . ' ' . $n['LName'], $by_pos['staff_nurse']))) ?: '—' ?></dd>
  <dt>Non-registered Nurses</dt><dd><?= h(implode(', ', array_map(fn($n) => $n['FName'] . ' ' . $n['LName'], $by_pos['non_registered']))) ?: '—' ?></dd>
</dl>

<h2>Patient Information</h2>
<?php if (!$patients): ?>
  <p><em>No patients on this ward.</em></p>
<?php else: ?>
<table>
  <thead><tr>
    <th>Patient No</th><th>Name</th><th>Care Unit</th><th>Bed</th><th>Consultant</th><th>Date Admitted</th>
  </tr></thead>
  <tbody>
  <?php foreach ($patients as $p): ?>
    <tr>
      <td><?= h($p['PatientNo']) ?></td>
      <td><?= h($p['PatientName']) ?></td>
      <td><?= h($p['CareUnitNo']) ?></td>
      <td><?= h($p['BedNo'] ?? '—') ?></td>
      <td><?= h($p['ConsultantName']) ?></td>
      <td><?= h(as_date($p['DateAdmitted']) ?? '—') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>

<p style="margin-top:16px;">
  <a class="btn-secondary" href="detail.php">← choose another ward</a>
  <a class="btn-secondary" href="list.php">all wards</a>
</p>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 2: Smoke-test**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000/wards/detail.php")  selector"
echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000/wards/detail.php?ward=Ortho%20Ward%20A")  detail"
curl -s "http://localhost:8000/wards/detail.php?ward=Ortho%20Ward%20A" | grep -c 'Patient Information'
kill %1
```
Expected: `200`, `200`, `1`.

- [ ] **Step 3: Commit**

```bash
git add milestone3/public/wards/detail.php
git commit -m "feat(m3): ward record form (detail.php)"
```

---

## Task 22: Form 3 — Consultant Team Record (`doctors/detail.php`)

**Files:**
- Create: `milestone3/public/doctors/detail.php`

- [ ] **Step 1: Write `milestone3/public/doctors/detail.php`**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pdo = db();
$id = $_GET['id'] ?? null;

if ($id === null) {
    require __DIR__ . '/../../includes/header.php'; ?>
    <h1>Consultant Team Record</h1>
    <form method="get">
      <label>Doctor Staff No <input type="number" name="id" required></label>
      <button class="btn" type="submit">Open</button>
    </form>
    <?php require __DIR__ . '/../../includes/footer.php'; exit;
}

$s = $pdo->prepare("
  SELECT d.StaffNo, d.FName, d.LName, d.Position, d.DateJoinedTeam,
         c.StaffNo AS ConsultantStaffNo, c.FName + ' ' + c.LName AS ConsultantName
  FROM DOCTOR d JOIN CONSULTANT c ON c.StaffNo = d.ConsultantStaffNo
  WHERE d.StaffNo = ?");
$s->execute([$id]);
$d = $s->fetch();
if (!$d) { http_response_code(404); echo "Doctor $id not found"; exit; }

$pe = $pdo->prepare("SELECT FromDate, ToDate, Position, Establishment FROM DOCTOR_PREV_EXPERIENCE WHERE StaffNo = ? ORDER BY FromDate");
$pe->execute([$id]);
$prev = $pe->fetchAll();

$pr = $pdo->prepare("SELECT ReviewDate, Grade FROM PERFORMANCE_REVIEW WHERE DoctorStaffNo = ? ORDER BY ReviewDate");
$pr->execute([$id]);
$reviews = $pr->fetchAll();

$position_label = ['s'=>'student','jh'=>'junior houseman','sh'=>'senior houseman','ar'=>'assistant registrar','r'=>'registrar'][$d['Position']] ?? $d['Position'];

require __DIR__ . '/../../includes/header.php'; ?>

<h1>Consultant Team Record</h1>
<dl class="kv">
  <dt>Staff No</dt><dd><?= h($d['StaffNo']) ?></dd>
  <dt>Name</dt><dd><?= h($d['FName'] . ' ' . $d['LName']) ?></dd>
  <dt>Position</dt><dd><?= h($position_label) ?> (<?= h($d['Position']) ?>)</dd>
  <dt>Date joined team</dt><dd><?= h(as_date($d['DateJoinedTeam']) ?? '—') ?></dd>
  <dt>Consultant</dt><dd><?= h($d['ConsultantName']) ?> (#<?= h($d['ConsultantStaffNo']) ?>)</dd>
</dl>

<h2>Previous Experience</h2>
<?php if (!$prev): ?>
  <p><em>No previous experience recorded.</em></p>
<?php else: ?>
<table>
  <thead><tr><th>From Date</th><th>To Date</th><th>Position</th><th>Establishment</th></tr></thead>
  <tbody>
  <?php foreach ($prev as $r): ?>
    <tr>
      <td><?= h(as_date($r['FromDate'])) ?></td>
      <td><?= h(as_date($r['ToDate'])) ?></td>
      <td><?= h($r['Position']) ?></td>
      <td><?= h($r['Establishment']) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>

<h2>Progress</h2>
<?php if (!$reviews): ?>
  <p><em>No performance reviews recorded.</em></p>
<?php else: ?>
<table>
  <thead><tr><th>Date</th><th>Performance Grade</th></tr></thead>
  <tbody>
  <?php foreach ($reviews as $r): ?>
    <tr>
      <td><?= h(as_date($r['ReviewDate'])) ?></td>
      <td><?= h($r['Grade']) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>

<p style="margin-top:16px;"><a class="btn-secondary" href="list.php">← back to doctors</a></p>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 2: Smoke-test**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000/doctors/detail.php?id=301")  detail 301"
curl -s "http://localhost:8000/doctors/detail.php?id=301" | grep -c 'Previous Experience\|Progress'
kill %1
```
Expected: `200`, `2`.

- [ ] **Step 3: Commit**

```bash
git add milestone3/public/doctors/detail.php
git commit -m "feat(m3): consultant team record form (doctors/detail.php)"
```

---

## How to apply the report template (tasks 23–29)

Each report page follows this shape:

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$sql = <<<SQL
{the report SQL}
SQL;

$rows = db()->query($sql)->fetchAll();   // or prepare/execute for filtered reports

require __DIR__ . '/../../includes/header.php'; ?>
<h1>{Report title}</h1>
<table>
  <thead><tr>{th columns}</tr></thead>
  <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>{td cells using h() and as_date()}</tr>
    <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

Filtered reports (Q9/Q10/Q11) wrap the table in `if ($filter_chosen) { ... } else { show form }`.

---

## Task 23: Reports Q1–Q3 (no filters)

**Files:**
- Create: `milestone3/public/reports/q01_consultant_teams.php`
- Create: `milestone3/public/reports/q02_ward_overview.php`
- Create: `milestone3/public/reports/q03_patient_complaints_treatments.php`

- [ ] **Step 1: Q1 — Consultants and their team doctors**

`milestone3/public/reports/q01_consultant_teams.php`:

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$sql = <<<SQL
SELECT c.StaffNo AS ConsultantID,
       c.FName + ' ' + c.LName AS Consultant,
       s.SpecialtyName,
       d.StaffNo AS DoctorID,
       d.FName + ' ' + d.LName AS Doctor,
       d.Position
FROM CONSULTANT c
JOIN SPECIALTY s ON s.SpecialtyID = c.SpecialtyID
LEFT JOIN DOCTOR d ON d.ConsultantStaffNo = c.StaffNo
ORDER BY c.StaffNo, d.Position, d.StaffNo
SQL;

$rows = db()->query($sql)->fetchAll();
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q1 — Consultants and their team doctors</h1>
<table>
  <thead><tr>
    <th>Consultant ID</th><th>Consultant</th><th>Specialty</th>
    <th>Doctor ID</th><th>Doctor</th><th>Position</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['ConsultantID']) ?></td>
      <td><?= h($r['Consultant']) ?></td>
      <td><?= h($r['SpecialtyName']) ?></td>
      <td><?= h($r['DoctorID'] ?? '—') ?></td>
      <td><?= h($r['Doctor'] ?? '— no doctors —') ?></td>
      <td><?= h($r['Position'] ?? '') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 2: Q2 — Wards with sisters, care units, head nurses**

`milestone3/public/reports/q02_ward_overview.php`:

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$sql = <<<SQL
SELECT w.WardName, s.SpecialtyName,
       (SELECT TOP 1 n.FName + ' ' + n.LName FROM NURSE n
          WHERE n.WardName = w.WardName AND n.Position = 'day_sister')   AS DaySister,
       (SELECT TOP 1 n.FName + ' ' + n.LName FROM NURSE n
          WHERE n.WardName = w.WardName AND n.Position = 'night_sister') AS NightSister,
       cu.CareUnitNo,
       hn.FName + ' ' + hn.LName AS HeadStaffNurse
FROM WARD w
JOIN SPECIALTY s ON s.SpecialtyID = w.SpecialtyID
LEFT JOIN CARE_UNIT cu ON cu.WardName = w.WardName
LEFT JOIN NURSE hn ON hn.StaffNo = cu.HeadNurseStaffNo
ORDER BY w.WardName, cu.CareUnitNo
SQL;

$rows = db()->query($sql)->fetchAll();
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q2 — Wards with sisters, care units, head nurses</h1>
<table>
  <thead><tr>
    <th>Ward</th><th>Specialty</th><th>Day Sister</th><th>Night Sister</th>
    <th>Care Unit</th><th>Head Staff Nurse</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['WardName']) ?></td>
      <td><?= h($r['SpecialtyName']) ?></td>
      <td><?= h($r['DaySister'] ?? '—') ?></td>
      <td><?= h($r['NightSister'] ?? '—') ?></td>
      <td><?= h($r['CareUnitNo'] ?? '—') ?></td>
      <td><?= h($r['HeadStaffNurse'] ?? '—') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 3: Q3 — Patients + complaints + treatments + dates**

`milestone3/public/reports/q03_patient_complaints_treatments.php`:

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$sql = <<<SQL
SELECT p.PatientNo, p.FName + ' ' + p.LName AS Patient,
       c.ComplaintName,
       t.TreatmentDescription,
       tr.TreatmentDate,
       d.FName + ' ' + d.LName AS Doctor
FROM PATIENT p
JOIN PATIENT_COMPLAINT pc ON pc.PatientNo = p.PatientNo
JOIN COMPLAINT c          ON c.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT_RECORD tr ON tr.PatientNo = pc.PatientNo AND tr.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT t     ON t.TreatmentID = tr.TreatmentID
LEFT JOIN DOCTOR d        ON d.StaffNo = tr.DoctorStaffNo
ORDER BY p.PatientNo, c.ComplaintID, tr.TreatmentNo
SQL;

$rows = db()->query($sql)->fetchAll();
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q3 — Patients with complaints and treatments</h1>
<table>
  <thead><tr><th>Patient No</th><th>Patient</th><th>Complaint</th><th>Treatment</th><th>Date</th><th>Doctor</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['PatientNo']) ?></td>
      <td><?= h($r['Patient']) ?></td>
      <td><?= h($r['ComplaintName']) ?></td>
      <td><?= h($r['TreatmentDescription'] ?? '—') ?></td>
      <td><?= h(as_date($r['TreatmentDate']) ?? '—') ?></td>
      <td><?= h($r['Doctor'] ?? '—') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 4: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
for p in /reports/q01_consultant_teams.php /reports/q02_ward_overview.php /reports/q03_patient_complaints_treatments.php; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${p}")  $p"
done
kill %1
git add milestone3/public/reports/q01_consultant_teams.php milestone3/public/reports/q02_ward_overview.php milestone3/public/reports/q03_patient_complaints_treatments.php
git commit -m "feat(m3): reports Q1–Q3"
```

---

## Task 24: Reports Q4–Q6

**Files:**
- Create: `milestone3/public/reports/q04_jh_patients_carenurse.php`
- Create: `milestone3/public/reports/q05_unique_specialty_consultants.php`
- Create: `milestone3/public/reports/q06_complaint_treatment_doctor_history.php`

Each follows the unfiltered report template (Task 23 template). The SQL for each:

- [ ] **Step 1: Q4 — Junior housemen + their patients + the staff nurse heading the patient's care unit**

```sql
SELECT d.StaffNo AS DoctorID, d.FName + ' ' + d.LName AS JuniorHouseman,
       p.PatientNo, p.FName + ' ' + p.LName AS Patient,
       p.WardName, p.CareUnitNo,
       hn.FName + ' ' + hn.LName AS HeadStaffNurse
FROM DOCTOR d
JOIN PATIENT p ON p.DoctorStaffNo = d.StaffNo
JOIN CARE_UNIT cu ON cu.CareUnitNo = p.CareUnitNo
LEFT JOIN NURSE hn ON hn.StaffNo = cu.HeadNurseStaffNo
WHERE d.Position = 'jh'
ORDER BY d.StaffNo, p.PatientNo
```
Header: `<th>Doctor ID</th><th>Junior Houseman</th><th>Patient No</th><th>Patient</th><th>Ward</th><th>Care Unit</th><th>Head Staff Nurse</th>`.

- [ ] **Step 2: Q5 — Consultants with a unique specialty**

```sql
SELECT c.StaffNo, c.FName + ' ' + c.LName AS Consultant, s.SpecialtyName
FROM CONSULTANT c
JOIN SPECIALTY s ON s.SpecialtyID = c.SpecialtyID
WHERE c.SpecialtyID IN (
    SELECT SpecialtyID FROM CONSULTANT GROUP BY SpecialtyID HAVING COUNT(*) = 1
)
ORDER BY s.SpecialtyName
```
Header: `<th>Staff No</th><th>Consultant</th><th>Specialty</th>`.

- [ ] **Step 3: Q6 — Complaints + treatments + experience history of treating doctor**

```sql
SELECT c.ComplaintName,
       t.TreatmentDescription,
       d.StaffNo AS DoctorID,
       d.FName + ' ' + d.LName AS Doctor,
       pe.FromDate, pe.ToDate, pe.Position AS PrevPosition, pe.Establishment
FROM TREATMENT_RECORD tr
JOIN COMPLAINT c ON c.ComplaintID = tr.ComplaintID
JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
JOIN DOCTOR d    ON d.StaffNo     = tr.DoctorStaffNo
LEFT JOIN DOCTOR_PREV_EXPERIENCE pe ON pe.StaffNo = d.StaffNo
ORDER BY c.ComplaintID, t.TreatmentID, d.StaffNo, pe.FromDate
```
Header: `<th>Complaint</th><th>Treatment</th><th>Doctor</th><th>From</th><th>To</th><th>Prev Position</th><th>Establishment</th>`.
Render dates via `as_date()`.

- [ ] **Step 4: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
for p in /reports/q04_jh_patients_carenurse.php /reports/q05_unique_specialty_consultants.php /reports/q06_complaint_treatment_doctor_history.php; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${p}")  $p"
done
kill %1
git add milestone3/public/reports/q04_jh_patients_carenurse.php milestone3/public/reports/q05_unique_specialty_consultants.php milestone3/public/reports/q06_complaint_treatment_doctor_history.php
git commit -m "feat(m3): reports Q4–Q6"
```

---

## Task 25: Reports Q7–Q8

**Files:**
- Create: `milestone3/public/reports/q07_patients_multi_complaints.php`
- Create: `milestone3/public/reports/q08_patients_grouped_treatment_complaint.php`

- [ ] **Step 1: Q7 — Patients with > 1 complaint and their treatments**

```sql
SELECT p.PatientNo, p.FName + ' ' + p.LName AS Patient,
       c.ComplaintName,
       t.TreatmentDescription,
       tr.TreatmentDate
FROM PATIENT p
JOIN PATIENT_COMPLAINT pc ON pc.PatientNo = p.PatientNo
JOIN COMPLAINT c          ON c.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT_RECORD tr ON tr.PatientNo = pc.PatientNo AND tr.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT t     ON t.TreatmentID = tr.TreatmentID
WHERE p.PatientNo IN (
    SELECT PatientNo FROM PATIENT_COMPLAINT
    GROUP BY PatientNo HAVING COUNT(*) > 1
)
ORDER BY p.PatientNo, c.ComplaintID, tr.TreatmentNo
```
Header: `<th>Patient No</th><th>Patient</th><th>Complaint</th><th>Treatment</th><th>Date</th>`.

- [ ] **Step 2: Q8 — Patients grouped by treatment within complaint**

```sql
SELECT c.ComplaintName,
       t.TreatmentDescription,
       p.PatientNo,
       p.FName + ' ' + p.LName AS Patient,
       tr.TreatmentDate
FROM TREATMENT_RECORD tr
JOIN PATIENT p   ON p.PatientNo = tr.PatientNo
JOIN COMPLAINT c ON c.ComplaintID = tr.ComplaintID
JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
ORDER BY c.ComplaintID, t.TreatmentID, p.PatientNo
```
Header: `<th>Complaint</th><th>Treatment</th><th>Patient No</th><th>Patient</th><th>Date</th>`.

- [ ] **Step 3: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
for p in /reports/q07_patients_multi_complaints.php /reports/q08_patients_grouped_treatment_complaint.php; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000${p}")  $p"
done
kill %1
git add milestone3/public/reports/q07_patients_multi_complaints.php milestone3/public/reports/q08_patients_grouped_treatment_complaint.php
git commit -m "feat(m3): reports Q7–Q8"
```

---

## Task 26: Report Q9 — Doctor Performance History (filter)

**Files:**
- Create: `milestone3/public/reports/q09_doctor_performance_history.php`

- [ ] **Step 1: Write the file**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pdo = db();
$doctors = $pdo->query("SELECT StaffNo, FName + ' ' + LName AS L FROM DOCTOR ORDER BY StaffNo")->fetchAll();
$doctor_id = $_GET['doctor'] ?? null;

$rows = []; $sql = '';
if ($doctor_id !== null && $doctor_id !== '') {
    $sql = <<<SQL
SELECT pr.ReviewDate, pr.Grade,
       c.StaffNo AS ConsultantID, c.FName + ' ' + c.LName AS Consultant
FROM PERFORMANCE_REVIEW pr
JOIN CONSULTANT c ON c.StaffNo = pr.ConsultantStaffNo
WHERE pr.DoctorStaffNo = ?
ORDER BY pr.ReviewDate
SQL;
    $s = $pdo->prepare($sql);
    $s->execute([$doctor_id]);
    $rows = $s->fetchAll();
}

require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q9 — Performance history for a doctor</h1>
<form method="get" style="margin-bottom:16px;">
  <label>Doctor
    <select name="doctor" required>
      <option value="">— choose —</option>
      <?php foreach ($doctors as $d): $sel = ((string)$d['StaffNo'] === (string)$doctor_id) ? ' selected' : ''; ?>
        <option value="<?= h($d['StaffNo']) ?>"<?= $sel ?>><?= h($d['StaffNo'].' — '.$d['L']) ?></option>
      <?php endforeach ?>
    </select>
  </label>
  <button class="btn" type="submit">Run</button>
</form>

<?php if ($doctor_id): ?>
<table>
  <thead><tr><th>Date</th><th>Grade</th><th>Consultant</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h(as_date($r['ReviewDate'])) ?></td>
      <td><?= h($r['Grade']) ?></td>
      <td><?= h($r['Consultant']) ?> (#<?= h($r['ConsultantID']) ?>)</td>
    </tr>
  <?php endforeach ?>
  <?php if (!$rows): ?><tr><td colspan="3"><em>No reviews for this doctor.</em></td></tr><?php endif ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php endif ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 2: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000/reports/q09_doctor_performance_history.php")  no filter"
echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000/reports/q09_doctor_performance_history.php?doctor=301")  doctor 301"
kill %1
git add milestone3/public/reports/q09_doctor_performance_history.php
git commit -m "feat(m3): report Q9 (doctor performance history with filter)"
```

---

## Task 27: Report Q10 — Patient Full Medical (filter)

**Files:**
- Create: `milestone3/public/reports/q10_patient_full_medical.php`

- [ ] **Step 1: Write the file**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pdo = db();
$patients = $pdo->query("SELECT PatientNo, FName + ' ' + LName AS L FROM PATIENT ORDER BY PatientNo")->fetchAll();
$patient_id = $_GET['patient'] ?? null;

$header_sql = $detail_sql = '';
$header = null; $details = [];
if ($patient_id !== null && $patient_id !== '') {
    $header_sql = <<<SQL
SELECT p.PatientNo, p.FName + ' ' + p.LName AS Patient, p.DOB, p.Address,
       p.WardName, p.CareUnitNo, p.BedNo, p.DateAdmitted,
       d.FName + ' ' + d.LName AS Doctor,
       c.FName + ' ' + c.LName AS Consultant
FROM PATIENT p
JOIN DOCTOR d ON d.StaffNo = p.DoctorStaffNo
JOIN CONSULTANT c ON c.StaffNo = d.ConsultantStaffNo
WHERE p.PatientNo = ?
SQL;
    $s = $pdo->prepare($header_sql); $s->execute([$patient_id]); $header = $s->fetch();

    $detail_sql = <<<SQL
SELECT cm.ComplaintName,
       tr.TreatmentNo, tr.TreatmentDate,
       tt.TreatmentDescription,
       dt.FName + ' ' + dt.LName AS TreatingDoctor
FROM PATIENT_COMPLAINT pc
JOIN COMPLAINT cm ON cm.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT_RECORD tr ON tr.PatientNo = pc.PatientNo AND tr.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT tt ON tt.TreatmentID = tr.TreatmentID
LEFT JOIN DOCTOR dt    ON dt.StaffNo = tr.DoctorStaffNo
WHERE pc.PatientNo = ?
ORDER BY pc.ComplaintID, tr.TreatmentNo
SQL;
    $s = $pdo->prepare($detail_sql); $s->execute([$patient_id]); $details = $s->fetchAll();
}

require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q10 — Full medical details for a patient</h1>
<form method="get" style="margin-bottom:16px;">
  <label>Patient
    <select name="patient" required>
      <option value="">— choose —</option>
      <?php foreach ($patients as $p): $sel = ((string)$p['PatientNo'] === (string)$patient_id) ? ' selected' : ''; ?>
        <option value="<?= h($p['PatientNo']) ?>"<?= $sel ?>><?= h($p['PatientNo'].' — '.$p['L']) ?></option>
      <?php endforeach ?>
    </select>
  </label>
  <button class="btn" type="submit">Run</button>
</form>

<?php if ($header): ?>
<dl class="kv">
  <dt>Patient No</dt><dd><?= h($header['PatientNo']) ?></dd>
  <dt>Name</dt><dd><?= h($header['Patient']) ?></dd>
  <dt>DOB</dt><dd><?= h(as_date($header['DOB'])) ?></dd>
  <dt>Address</dt><dd><?= h($header['Address']) ?></dd>
  <dt>Ward / Care Unit / Bed</dt><dd><?= h($header['WardName']) ?> / <?= h($header['CareUnitNo']) ?> / <?= h($header['BedNo'] ?? '—') ?></dd>
  <dt>Admitted</dt><dd><?= h(as_date($header['DateAdmitted']) ?? '—') ?></dd>
  <dt>Doctor / Consultant</dt><dd><?= h($header['Doctor']) ?> / <?= h($header['Consultant']) ?></dd>
</dl>

<h2>Treatments</h2>
<table>
  <thead><tr><th>Complaint</th><th>#</th><th>Date</th><th>Treatment</th><th>Doctor</th></tr></thead>
  <tbody>
  <?php foreach ($details as $r): ?>
    <tr>
      <td><?= h($r['ComplaintName']) ?></td>
      <td><?= h($r['TreatmentNo'] ?? '—') ?></td>
      <td><?= h(as_date($r['TreatmentDate']) ?? '—') ?></td>
      <td><?= h($r['TreatmentDescription'] ?? '—') ?></td>
      <td><?= h($r['TreatingDoctor'] ?? '—') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL (header)</summary><pre><?= h($header_sql) ?></pre></details>
<details class="sql"><summary>SQL (details)</summary><pre><?= h($detail_sql) ?></pre></details>
<?php elseif ($patient_id): ?>
<p><em>Patient not found.</em></p>
<?php endif ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 2: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000/reports/q10_patient_full_medical.php?patient=1001")  patient 1001"
kill %1
git add milestone3/public/reports/q10_patient_full_medical.php
git commit -m "feat(m3): report Q10 (full medical details with patient filter)"
```

---

## Task 28: Report Q11 — Treatments for a Complaint, Date Range (filter)

**Files:**
- Create: `milestone3/public/reports/q11_treatments_for_complaint_daterange.php`

- [ ] **Step 1: Write the file**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$pdo = db();
$complaints = $pdo->query("SELECT ComplaintID, ComplaintName FROM COMPLAINT ORDER BY ComplaintID")->fetchAll();
$cid   = $_GET['complaint']  ?? null;
$start = $_GET['start_date'] ?? null;
$end   = $_GET['end_date']   ?? null;

$rows = []; $sql = ''; $error = null;
if ($cid && $start && $end) {
    if (DateTime::createFromFormat('Y-m-d', $start) === false || DateTime::createFromFormat('Y-m-d', $end) === false) {
        $error = 'Dates must be YYYY-MM-DD.';
    } else {
        $sql = <<<SQL
SELECT tr.PatientNo, p.FName + ' ' + p.LName AS Patient,
       tr.TreatmentDate,
       t.TreatmentID, t.TreatmentDescription,
       d.FName + ' ' + d.LName AS Doctor
FROM TREATMENT_RECORD tr
JOIN PATIENT p ON p.PatientNo = tr.PatientNo
JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
JOIN DOCTOR d ON d.StaffNo = tr.DoctorStaffNo
WHERE tr.ComplaintID = ?
  AND tr.TreatmentDate BETWEEN ? AND ?
ORDER BY t.TreatmentID, tr.TreatmentDate
SQL;
        $s = $pdo->prepare($sql);
        $s->execute([$cid, $start, $end]);
        $rows = $s->fetchAll();
    }
}

require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q11 — Treatments given for a complaint between two dates</h1>
<form method="get" style="margin-bottom:16px;">
  <label>Complaint
    <select name="complaint" required>
      <option value="">— choose —</option>
      <?php foreach ($complaints as $c): $sel = ((string)$c['ComplaintID'] === (string)$cid) ? ' selected' : ''; ?>
        <option value="<?= h($c['ComplaintID']) ?>"<?= $sel ?>><?= h($c['ComplaintID'].' — '.$c['ComplaintName']) ?></option>
      <?php endforeach ?>
    </select>
  </label>
  <label>Start date <input type="date" name="start_date" value="<?= h($start) ?>" required></label>
  <label>End date   <input type="date" name="end_date"   value="<?= h($end)   ?>" required></label>
  <button class="btn" type="submit">Run</button>
</form>

<?php if ($error): ?><div class="error-banner"><?= h($error) ?></div><?php endif ?>
<?php if ($cid && $start && $end && !$error): ?>
<table>
  <thead><tr><th>Treatment ID</th><th>Treatment</th><th>Date</th><th>Patient</th><th>Doctor</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['TreatmentID']) ?></td>
      <td><?= h($r['TreatmentDescription']) ?></td>
      <td><?= h(as_date($r['TreatmentDate'])) ?></td>
      <td><?= h($r['PatientNo']) ?> — <?= h($r['Patient']) ?></td>
      <td><?= h($r['Doctor']) ?></td>
    </tr>
  <?php endforeach ?>
  <?php if (!$rows): ?><tr><td colspan="5"><em>No treatments matched.</em></td></tr><?php endif ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php endif ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 2: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000/reports/q11_treatments_for_complaint_daterange.php?complaint=6&start_date=2026-01-01&end_date=2026-02-28")  Q11 filtered"
kill %1
git add milestone3/public/reports/q11_treatments_for_complaint_daterange.php
git commit -m "feat(m3): report Q11 (treatments by complaint+date range)"
```

---

## Task 29: Report Q12 — Position Counts

**Files:**
- Create: `milestone3/public/reports/q12_position_counts.php`

- [ ] **Step 1: Write the file**

```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

$sql = <<<SQL
SELECT Position, COUNT(*) AS PositionCount
FROM (
    SELECT Position FROM DOCTOR
    UNION ALL
    SELECT Position FROM NURSE
    UNION ALL
    SELECT 'consultant' AS Position FROM CONSULTANT
) staff
GROUP BY Position
ORDER BY PositionCount DESC, Position
SQL;

$rows = db()->query($sql)->fetchAll();
require __DIR__ . '/../../includes/header.php'; ?>
<h1>Q12 — Staff positions and counts</h1>
<table>
  <thead><tr><th>Position</th><th>Count</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= h($r['Position']) ?></td><td><?= h($r['PositionCount']) ?></td></tr>
  <?php endforeach ?>
  </tbody>
</table>
<details class="sql"><summary>SQL</summary><pre><?= h($sql) ?></pre></details>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
```

- [ ] **Step 2: Smoke-test + commit**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
echo "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8000/reports/q12_position_counts.php")  Q12"
kill %1
git add milestone3/public/reports/q12_position_counts.php
git commit -m "feat(m3): report Q12 (position counts)"
```

---

## Task 30: Consolidated `queries.sql` (SQL deliverable)

**Files:**
- Create: `milestone3/queries.sql`

This file is the standalone SQL deliverable — the same queries the report pages execute, but runnable directly via `pymssql` or `sqlcmd`. It supports the 20% "SQL statements" rubric row.

- [ ] **Step 1: Write `milestone3/queries.sql`**

```sql
-- IVOR Hospital — Milestone 3 Reports
-- Run against the IVORHospital database after milestone2/run_scripts.py and milestone3/run_schema_additions.py.

USE IVORHospital;
GO

-- =====================================================================
-- Q1. Consultants and the doctors in their team.
-- =====================================================================
SELECT c.StaffNo AS ConsultantID, c.FName + ' ' + c.LName AS Consultant,
       s.SpecialtyName,
       d.StaffNo AS DoctorID, d.FName + ' ' + d.LName AS Doctor, d.Position
FROM CONSULTANT c
JOIN SPECIALTY s ON s.SpecialtyID = c.SpecialtyID
LEFT JOIN DOCTOR d ON d.ConsultantStaffNo = c.StaffNo
ORDER BY c.StaffNo, d.Position, d.StaffNo;
GO

-- =====================================================================
-- Q2. Wards with respective sisters, care units and head staff nurses.
-- =====================================================================
SELECT w.WardName, s.SpecialtyName,
       (SELECT TOP 1 n.FName + ' ' + n.LName FROM NURSE n
          WHERE n.WardName = w.WardName AND n.Position = 'day_sister')   AS DaySister,
       (SELECT TOP 1 n.FName + ' ' + n.LName FROM NURSE n
          WHERE n.WardName = w.WardName AND n.Position = 'night_sister') AS NightSister,
       cu.CareUnitNo,
       hn.FName + ' ' + hn.LName AS HeadStaffNurse
FROM WARD w
JOIN SPECIALTY s ON s.SpecialtyID = w.SpecialtyID
LEFT JOIN CARE_UNIT cu ON cu.WardName = w.WardName
LEFT JOIN NURSE hn ON hn.StaffNo = cu.HeadNurseStaffNo
ORDER BY w.WardName, cu.CareUnitNo;
GO

-- =====================================================================
-- Q3. Patients and their complaints, treatments and treatment dates.
-- =====================================================================
SELECT p.PatientNo, p.FName + ' ' + p.LName AS Patient,
       c.ComplaintName,
       t.TreatmentDescription,
       tr.TreatmentDate,
       d.FName + ' ' + d.LName AS Doctor
FROM PATIENT p
JOIN PATIENT_COMPLAINT pc ON pc.PatientNo = p.PatientNo
JOIN COMPLAINT c          ON c.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT_RECORD tr ON tr.PatientNo = pc.PatientNo AND tr.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT t     ON t.TreatmentID = tr.TreatmentID
LEFT JOIN DOCTOR d        ON d.StaffNo = tr.DoctorStaffNo
ORDER BY p.PatientNo, c.ComplaintID, tr.TreatmentNo;
GO

-- =====================================================================
-- Q4. Junior housemen + their patients + the staff nurse heading the
--     patient's care unit.
-- =====================================================================
SELECT d.StaffNo AS DoctorID, d.FName + ' ' + d.LName AS JuniorHouseman,
       p.PatientNo, p.FName + ' ' + p.LName AS Patient,
       p.WardName, p.CareUnitNo,
       hn.FName + ' ' + hn.LName AS HeadStaffNurse
FROM DOCTOR d
JOIN PATIENT p ON p.DoctorStaffNo = d.StaffNo
JOIN CARE_UNIT cu ON cu.CareUnitNo = p.CareUnitNo
LEFT JOIN NURSE hn ON hn.StaffNo = cu.HeadNurseStaffNo
WHERE d.Position = 'jh'
ORDER BY d.StaffNo, p.PatientNo;
GO

-- =====================================================================
-- Q5. Consultants with a unique specialty.
-- =====================================================================
SELECT c.StaffNo, c.FName + ' ' + c.LName AS Consultant, s.SpecialtyName
FROM CONSULTANT c
JOIN SPECIALTY s ON s.SpecialtyID = c.SpecialtyID
WHERE c.SpecialtyID IN (
    SELECT SpecialtyID FROM CONSULTANT GROUP BY SpecialtyID HAVING COUNT(*) = 1
)
ORDER BY s.SpecialtyName;
GO

-- =====================================================================
-- Q6. Complaints, treatments given for that complaint, and the
--     experience history of the treating doctor.
-- =====================================================================
SELECT c.ComplaintName,
       t.TreatmentDescription,
       d.StaffNo AS DoctorID,
       d.FName + ' ' + d.LName AS Doctor,
       pe.FromDate, pe.ToDate, pe.Position AS PrevPosition, pe.Establishment
FROM TREATMENT_RECORD tr
JOIN COMPLAINT c ON c.ComplaintID = tr.ComplaintID
JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
JOIN DOCTOR d    ON d.StaffNo     = tr.DoctorStaffNo
LEFT JOIN DOCTOR_PREV_EXPERIENCE pe ON pe.StaffNo = d.StaffNo
ORDER BY c.ComplaintID, t.TreatmentID, d.StaffNo, pe.FromDate;
GO

-- =====================================================================
-- Q7. Patients with more than one complaint and their treatments.
-- =====================================================================
SELECT p.PatientNo, p.FName + ' ' + p.LName AS Patient,
       c.ComplaintName,
       t.TreatmentDescription,
       tr.TreatmentDate
FROM PATIENT p
JOIN PATIENT_COMPLAINT pc ON pc.PatientNo = p.PatientNo
JOIN COMPLAINT c          ON c.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT_RECORD tr ON tr.PatientNo = pc.PatientNo AND tr.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT t     ON t.TreatmentID = tr.TreatmentID
WHERE p.PatientNo IN (
    SELECT PatientNo FROM PATIENT_COMPLAINT
    GROUP BY PatientNo HAVING COUNT(*) > 1
)
ORDER BY p.PatientNo, c.ComplaintID, tr.TreatmentNo;
GO

-- =====================================================================
-- Q8. Patients grouped by treatment within complaint.
-- =====================================================================
SELECT c.ComplaintName,
       t.TreatmentDescription,
       p.PatientNo,
       p.FName + ' ' + p.LName AS Patient,
       tr.TreatmentDate
FROM TREATMENT_RECORD tr
JOIN PATIENT p   ON p.PatientNo = tr.PatientNo
JOIN COMPLAINT c ON c.ComplaintID = tr.ComplaintID
JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
ORDER BY c.ComplaintID, t.TreatmentID, p.PatientNo;
GO

-- =====================================================================
-- Q9. Performance history for a particular doctor (parameterized).
--     Run with @DoctorStaffNo set to the chosen doctor.
-- =====================================================================
DECLARE @DoctorStaffNo INT = 301;
SELECT pr.ReviewDate, pr.Grade,
       c.StaffNo AS ConsultantID, c.FName + ' ' + c.LName AS Consultant
FROM PERFORMANCE_REVIEW pr
JOIN CONSULTANT c ON c.StaffNo = pr.ConsultantStaffNo
WHERE pr.DoctorStaffNo = @DoctorStaffNo
ORDER BY pr.ReviewDate;
GO

-- =====================================================================
-- Q10. Full medical details for a particular patient (parameterized).
-- =====================================================================
DECLARE @PatientNo INT = 1001;

-- Header
SELECT p.PatientNo, p.FName + ' ' + p.LName AS Patient, p.DOB, p.Address,
       p.WardName, p.CareUnitNo, p.BedNo, p.DateAdmitted,
       d.FName + ' ' + d.LName AS Doctor,
       c.FName + ' ' + c.LName AS Consultant
FROM PATIENT p
JOIN DOCTOR d ON d.StaffNo = p.DoctorStaffNo
JOIN CONSULTANT c ON c.StaffNo = d.ConsultantStaffNo
WHERE p.PatientNo = @PatientNo;

-- Treatments
SELECT cm.ComplaintName,
       tr.TreatmentNo, tr.TreatmentDate,
       tt.TreatmentDescription,
       dt.FName + ' ' + dt.LName AS TreatingDoctor
FROM PATIENT_COMPLAINT pc
JOIN COMPLAINT cm ON cm.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT_RECORD tr ON tr.PatientNo = pc.PatientNo AND tr.ComplaintID = pc.ComplaintID
LEFT JOIN TREATMENT tt ON tt.TreatmentID = tr.TreatmentID
LEFT JOIN DOCTOR dt    ON dt.StaffNo = tr.DoctorStaffNo
WHERE pc.PatientNo = @PatientNo
ORDER BY pc.ComplaintID, tr.TreatmentNo;
GO

-- =====================================================================
-- Q11. Treatments for a complaint between two dates, ordered by
--      treatment (parameterized).
-- =====================================================================
DECLARE @ComplaintID INT = 6, @StartDate DATE = '2026-01-01', @EndDate DATE = '2026-02-28';
SELECT tr.PatientNo, p.FName + ' ' + p.LName AS Patient,
       tr.TreatmentDate,
       t.TreatmentID, t.TreatmentDescription,
       d.FName + ' ' + d.LName AS Doctor
FROM TREATMENT_RECORD tr
JOIN PATIENT p ON p.PatientNo = tr.PatientNo
JOIN TREATMENT t ON t.TreatmentID = tr.TreatmentID
JOIN DOCTOR d ON d.StaffNo = tr.DoctorStaffNo
WHERE tr.ComplaintID = @ComplaintID
  AND tr.TreatmentDate BETWEEN @StartDate AND @EndDate
ORDER BY t.TreatmentID, tr.TreatmentDate;
GO

-- =====================================================================
-- Q12. Different positions held by staff and the count per position.
-- =====================================================================
SELECT Position, COUNT(*) AS PositionCount
FROM (
    SELECT Position FROM DOCTOR
    UNION ALL
    SELECT Position FROM NURSE
    UNION ALL
    SELECT 'consultant' AS Position FROM CONSULTANT
) staff
GROUP BY Position
ORDER BY PositionCount DESC, Position;
GO
```

- [ ] **Step 2: Verify all 12 queries run without error**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
python -c "
import pymssql, re
conn = pymssql.connect(server='localhost', port=1433, user='SA', password='IvorHospital2026!', database='IVORHospital', autocommit=True)
cur = conn.cursor()
sql = open('milestone3/queries.sql').read()
batches = [b.strip() for b in re.split(r'^\s*GO\s*\$', sql, flags=re.M | re.I) if b.strip()]
for i, b in enumerate(batches, 1):
    try:
        cur.execute(b)
        # drain results
        while True:
            try: cur.fetchall()
            except: pass
            if not cur.nextset(): break
        print(f'  batch {i}: ok')
    except Exception as e:
        print(f'  batch {i}: FAIL — {e}')
        raise SystemExit(1)
print('all queries executed cleanly')
"
```
Expected: every batch `ok`, then `all queries executed cleanly`.

- [ ] **Step 3: Commit**

```bash
git add milestone3/queries.sql
git commit -m "feat(m3): standalone queries.sql for SQL-statements deliverable"
```

---

## Task 31: Validator unit tests

**Files:**
- Create: `milestone3/tests/test_validators.php`

- [ ] **Step 1: Write the test runner**

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/validators.php';

$failures = 0;

function check(string $label, $expected, $actual): void {
    global $failures;
    if ($expected === $actual) {
        echo "  PASS $label\n";
    } else {
        echo "  FAIL $label\n";
        echo "    expected: " . var_export($expected, true) . "\n";
        echo "    actual:   " . var_export($actual, true) . "\n";
        $failures++;
    }
}

echo "v_int:\n";
check('v_int valid',     [42, null],             v_int('42', 'x'));
check('v_int empty req', [null, 'x is required'], v_int('', 'x'));
check('v_int empty opt', [null, null],            v_int('', 'x', false));
check('v_int alpha',     [null, 'x must be an integer'], v_int('abc', 'x'));

echo "v_str:\n";
check('v_str valid',     ['hi', null],                            v_str('hi', 'x', 50));
check('v_str trim',      ['hi', null],                            v_str('  hi  ', 'x', 50));
check('v_str over max',  [null, 'x must be ≤ 3 characters'],      v_str('xyzw', 'x', 3));
check('v_str empty req', [null, 'x is required'],                  v_str('', 'x', 50));
check('v_str empty opt', ['', null],                                v_str('', 'x', 50, false));

echo "v_date:\n";
check('v_date valid',  ['2026-01-15', null],                      v_date('2026-01-15', 'd'));
check('v_date wrong',  [null, 'd must be YYYY-MM-DD'],            v_date('2026-13-01', 'd'));
check('v_date format', [null, 'd must be YYYY-MM-DD'],            v_date('15/01/2026', 'd'));

echo "v_in:\n";
check('v_in valid',     ['A', null],                                                      v_in('A', 'g', ['A','B','C','D','F']));
check('v_in invalid',   [null, 'g must be one of: A, B, C, D, F'],                        v_in('X', 'g', ['A','B','C','D','F']));

echo "\n$failures failures\n";
exit($failures > 0 ? 1 : 0);
```

- [ ] **Step 2: Run the tests**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
php milestone3/tests/test_validators.php
```
Expected: all `PASS`, then `0 failures`. Exit 0.

- [ ] **Step 3: Commit**

```bash
git add milestone3/tests/test_validators.php
git commit -m "test(m3): validator unit tests"
```

---

## Task 32: Integration smoke test (Python harness)

**Files:**
- Create: `milestone3/tests/smoke.py`

This script hits every URL with `urllib`, checks for HTTP 200, and asserts a key text fragment is present in each response. It catches broken pages before the demo.

- [ ] **Step 1: Write `milestone3/tests/smoke.py`**

```python
"""End-to-end smoke test. Boots `php -S` first, then run this."""
import sys
import urllib.request
import urllib.parse
import urllib.error

BASE = 'http://localhost:8000'

# (path, expected_substring)
PAGES = [
    ('/index.php',                                       'Dashboard'),
    # entity lists
    ('/specialties/list.php',                            'Specialties'),
    ('/wards/list.php',                                  'Wards'),
    ('/beds/list.php',                                   'Beds'),
    ('/care_units/list.php',                             'Care'),
    ('/nurses/list.php',                                 'Nurses'),
    ('/consultants/list.php',                            'Consultants'),
    ('/doctors/list.php',                                'Doctors'),
    ('/patients/list.php',                               'Patients'),
    ('/complaints/list.php',                             'Complaints'),
    ('/treatments/list.php',                             'Treatments'),
    ('/patient_complaints/list.php',                     'Patient'),
    ('/treatment_records/list.php',                      'Treatment'),
    ('/performance_reviews/list.php',                    'Performance'),
    ('/prev_experience/list.php',                        'Prev'),
    # new pages
    ('/specialties/new.php',                             'Specialty'),
    ('/wards/new.php',                                   'Ward'),
    # forms
    ('/patients/detail.php?id=1001',                     'Medical History'),
    ('/wards/detail.php?ward=' + urllib.parse.quote('Ortho Ward A'),
                                                          'Patient Information'),
    ('/doctors/detail.php?id=301',                       'Previous Experience'),
    # reports
    ('/reports/q01_consultant_teams.php',                'Q1'),
    ('/reports/q02_ward_overview.php',                   'Q2'),
    ('/reports/q03_patient_complaints_treatments.php',   'Q3'),
    ('/reports/q04_jh_patients_carenurse.php',           'Q4'),
    ('/reports/q05_unique_specialty_consultants.php',    'Q5'),
    ('/reports/q06_complaint_treatment_doctor_history.php','Q6'),
    ('/reports/q07_patients_multi_complaints.php',       'Q7'),
    ('/reports/q08_patients_grouped_treatment_complaint.php','Q8'),
    ('/reports/q09_doctor_performance_history.php?doctor=301','Q9'),
    ('/reports/q10_patient_full_medical.php?patient=1001','Q10'),
    ('/reports/q11_treatments_for_complaint_daterange.php?complaint=6&start_date=2026-01-01&end_date=2026-02-28','Q11'),
    ('/reports/q12_position_counts.php',                 'Q12'),
]

# 404 / error checks
NEGATIVES = [
    ('/patients/detail.php?id=99999', 404),
    ('/doctors/detail.php?id=99999',  404),
]


def get(path: str) -> tuple[int, str]:
    try:
        with urllib.request.urlopen(BASE + path, timeout=10) as r:
            return r.status, r.read().decode('utf-8', errors='replace')
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode('utf-8', errors='replace') if e.fp else ''


fails = 0
for path, want in PAGES:
    code, body = get(path)
    if code != 200 or want not in body:
        print(f'FAIL {code:>3} {path}  (looking for "{want}")')
        fails += 1
    else:
        print(f' OK  200 {path}')

for path, want_code in NEGATIVES:
    code, _ = get(path)
    if code != want_code:
        print(f'FAIL {code:>3} {path}  (expected {want_code})')
        fails += 1
    else:
        print(f' OK  {code} {path}')

print(f'\n{fails} failures')
sys.exit(0 if fails == 0 else 1)
```

- [ ] **Step 2: Run the smoke test**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
php -S localhost:8000 -t milestone3/public &
PHP_PID=$!
sleep 1
python milestone3/tests/smoke.py
RESULT=$?
kill $PHP_PID
exit $RESULT
```
Expected: every page `OK`, `0 failures`, exit 0.

- [ ] **Step 3: Commit**

```bash
git add milestone3/tests/smoke.py
git commit -m "test(m3): end-to-end smoke harness"
```

---

## Task 33: Cross-platform README

**Files:**
- Modify: `milestone3/README.md` (replace the scaffold from Task 1)

- [ ] **Step 1: Replace `milestone3/README.md` with full content**

```markdown
# IVOR Hospital — Milestone 3

PHP web application implementing CRUD over all 14 entities of the IVOR DB plus
the 3 manual record forms and 12 reports specified in the project brief.
Runs against the existing milestone-2 SQL Server schema, with two cross-platform
driver paths (FreeTDS/dblib on macOS/Linux; sqlsrv on Windows).

Spec: `../docs/superpowers/specs/2026-05-07-milestone3-design.md`

## macOS (ARM64) setup

```bash
# 1. Install PHP + FreeTDS
brew install php freetds

# 2. Make sure pdo_dblib is loaded
php -m | grep pdo_dblib   # if missing: pecl install pdo_dblib

# 3. Start the existing SQL Edge container
docker start ivor-sql-edge   # the M2 container

# 4. Apply schema (M2 + M3) if not already applied
python milestone2/run_scripts.py
python milestone3/run_schema_additions.py

# 5. Configure env
cp milestone3/config/.env.example milestone3/.env
# defaults are correct for this Mac

# 6. Run
php -S localhost:8000 -t milestone3/public
```

Open <http://localhost:8000>.

## Windows setup

```bat
:: 1. Install PHP for Windows from https://windows.php.net/download/  (zip)
::    Extract to C:\php and add to PATH.

:: 2. Drop php_pdo_sqlsrv_*.dll and php_sqlsrv_*.dll into C:\php\ext\
::    Download from PECL: https://pecl.php.net/package/sqlsrv

:: 3. In php.ini, enable:
::    extension=pdo_sqlsrv
::    extension=sqlsrv

:: 4. Verify
php -m | findstr sqlsrv

:: 5. Install SQL Server: either Docker Desktop with the SQL Edge image,
::    or SQL Server Express native install.

:: 6. Apply schema
python milestone2\run_scripts.py
python milestone3\run_schema_additions.py

:: 7. Configure env (PowerShell or notepad)
copy milestone3\config\.env.example milestone3\.env
:: Edit milestone3\.env: set DB_DRIVER=sqlsrv

:: 8. Run
php -S localhost:8000 -t milestone3/public
```

Open <http://localhost:8000>.

## Layout

```
milestone3/
├── 00_schema_additions.sql      ALTERs + new DOCTOR_PREV_EXPERIENCE table (idempotent)
├── 00_seed_additions.sql        Backfill DateAdmitted, DateJoinedTeam, prev experience
├── run_schema_additions.py      Runs the two SQL scripts via pymssql
├── queries.sql                  All 12 spec queries as standalone SQL
├── tests/
│   ├── test_validators.php      Unit tests for input validators
│   └── smoke.py                 End-to-end HTTP smoke test
├── config/.env.example          Env template
├── includes/                    Shared db.php, helpers.php, validators.php, layout
└── public/                      Web root for `php -S`
    ├── index.php                Dashboard
    ├── assets/style.css
    ├── <14 entity folders>/     CRUD pages
    └── reports/                 Q1–Q12
```

## Demo

1. <http://localhost:8000/> — dashboard with row counts
2. CRUD walkthrough on Patients
3. The three forms:
   - <http://localhost:8000/patients/detail.php?id=1001> — Patient Record
   - <http://localhost:8000/wards/detail.php?ward=Ortho%20Ward%20A> — Ward Record
   - <http://localhost:8000/doctors/detail.php?id=301> — Consultant Team Record
4. The 12 reports under <http://localhost:8000/reports/>
5. Click "SQL" `<details>` on any report to see the underlying query

## Tests

```bash
php milestone3/tests/test_validators.php
# unit tests — must pass before commit

# Smoke test (boot dev server first)
php -S localhost:8000 -t milestone3/public &
python milestone3/tests/smoke.py
kill %1
```

## Troubleshooting

| Symptom | Cause / Fix |
|---|---|
| `could not find driver` | `pdo_dblib` (Mac) or `pdo_sqlsrv` (Windows) not loaded; check `php -m`. |
| Dates render with time component | `as_date()` not used in the view — wrap the value. |
| `database unavailable` page | SQL Edge container not running; `docker start ivor-sql-edge`. |
| `FOREIGN KEY constraint` error on delete | Other rows still reference this — friendly message identifies the table. |
```

- [ ] **Step 2: Commit**

```bash
git add milestone3/README.md
git commit -m "docs(m3): cross-platform README"
```

---

## Task 34: Project Report (`milestone2/Project_Report.docx`) update

**Files:**
- Modify: `milestone2/Project_Report.docx` (manually, in a word processor)

This is a manual document edit, not a code change. The plan documents what to add.

- [ ] **Step 1: Open `milestone2/Project_Report.docx`** in Word / Pages / LibreOffice.

- [ ] **Step 2: Add a section "Milestone 3 — Frontend & Backend"** containing:
  1. **Overview paragraph** — pulled from the spec's Goals & Scope section.
  2. **Schema additions table** with three rows: `Patient.DateAdmitted`, `Doctor.DateJoinedTeam`, `DOCTOR_PREV_EXPERIENCE` table.
  3. **Form screenshots** — paste 3 PNG screenshots:
     - `patients/detail.php?id=1001` (Patient Record)
     - `wards/detail.php?ward=Ortho%20Ward%20A` (Ward Record)
     - `doctors/detail.php?id=301` (Consultant Team Record)
  4. **Report screenshots** — paste 12 screenshots, one per report page; for Q9/Q10/Q11 capture the page after entering filters.
  5. **The 12 SQL queries** — paste the contents of `milestone3/queries.sql` (or each query inline in its own subsection).
  6. **Cross-platform setup snippet** — copy the macOS + Windows blocks from the README.

- [ ] **Step 3: Capture screenshots**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
mkdir -p milestone3/screenshots
php -S localhost:8000 -t milestone3/public &
sleep 1
# On macOS, use Cmd-Shift-4 for region screenshots and save to milestone3/screenshots/
# Recommended filenames:
#   form1_patient_record.png
#   form2_ward_record.png
#   form3_consultant_team.png
#   q01.png ... q12.png
echo "Now take screenshots, then press any key..."
read -n 1
kill %1
```

- [ ] **Step 4: Commit screenshots and updated report**

```bash
git add milestone2/Project_Report.docx milestone3/screenshots/
git commit -m "docs(m3): updated project report with M3 section + screenshots"
```

---

## Task 35: Update `ER_Diagram_and_Schema.md` for the schema additions

**Files:**
- Modify: `ER_Diagram_and_Schema.md`

- [ ] **Step 1: Add the three new fields/tables to the existing markdown**

Append to the Mermaid block (just before the closing ``` ``` ```):

```mermaid
    PATIENT {
        date DateAdmitted
    }
    DOCTOR {
        date DateJoinedTeam
    }
    DOCTOR_PREV_EXPERIENCE {
        int StaffNo PK,FK
        date FromDate PK
        date ToDate
        varchar Position PK
        varchar Establishment PK
    }

    DOCTOR ||--|{ DOCTOR_PREV_EXPERIENCE : "has prior roles (1:N)"
```

(Or, since Mermaid disallows duplicate-name entity declarations, add the new columns inline in the existing PATIENT / DOCTOR blocks instead of repeating them.)

- [ ] **Step 2: Add a new "M3 schema additions" section after the existing schema tables**

```markdown
---

## M3 Schema Additions (added 2026-05-07)

| Field / Table | Purpose |
|---|---|
| `PATIENT.DateAdmitted DATE NULL` | Required by the Ward Record form's "Date Admitted" column. |
| `DOCTOR.DateJoinedTeam DATE NULL` | Required by the Consultant Team Record form. |
| `DOCTOR_PREV_EXPERIENCE` (StaffNo, FromDate, ToDate, Position, Establishment) | Required by the Consultant Team Record form's "Previous Experience" sub-table; also referenced by Q6. Composite PK on (StaffNo, FromDate, Position, Establishment). |

These additions are applied by `milestone3/00_schema_additions.sql` (idempotent) and backfilled by `milestone3/00_seed_additions.sql`.
```

- [ ] **Step 3: Commit**

```bash
git add ER_Diagram_and_Schema.md
git commit -m "docs(m3): document schema additions in ER/schema markdown"
```

---

## Task 36: Final dry-run + submission checklist

- [ ] **Step 1: Reset DB, re-run migrations, verify counts**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
docker stop ivor-sql-edge && docker start ivor-sql-edge
sleep 5
python milestone2/run_scripts.py
python milestone3/run_schema_additions.py
```
Expected: clean run; verification queries report 30 patients, 12 doctors, 24 prev-exp rows.

- [ ] **Step 2: Run unit tests**

```bash
php milestone3/tests/test_validators.php
```
Expected: `0 failures`.

- [ ] **Step 3: Run smoke test**

```bash
php -S localhost:8000 -t milestone3/public &
sleep 1
python milestone3/tests/smoke.py
RESULT=$?
kill %1
[ $RESULT -eq 0 ] && echo "DRY-RUN PASS" || echo "DRY-RUN FAIL"
```
Expected: `DRY-RUN PASS`.

- [ ] **Step 4: Manual demo walk-through**

```bash
php -S localhost:8000 -t milestone3/public &
```
Visit each in a browser and confirm:
- [ ] `http://localhost:8000/` — dashboard loads, counts visible
- [ ] CRUD round-trip on Patients: create → see in list → edit → delete (use a test PatientNo like 9999, then clean up)
- [ ] `/patients/detail.php?id=1001` — full Patient Record renders
- [ ] `/wards/detail.php?ward=Ortho%20Ward%20A` — Ward Record renders
- [ ] `/doctors/detail.php?id=301` — Consultant Team Record renders
- [ ] All 12 reports load; Q9/Q10/Q11 filters work
- [ ] SQL `<details>` collapsible visible on a report page

```bash
kill %1
```

- [ ] **Step 5: Verify acceptance criteria**

Walk through each AC bullet from the spec (`docs/superpowers/specs/2026-05-07-milestone3-design.md` §9) and tick it off.

- [ ] **Step 6: Final commit + tag**

```bash
git add -A
git status     # confirm nothing unexpected
git diff --cached --stat
git commit -m "chore(m3): final dry-run pass" --allow-empty
git tag milestone-3-submission
git log --oneline -20
```

- [ ] **Step 7: Package for submission (Google Classroom)**

```bash
cd "/Users/ibraheenfarooq/Uni/DB Lab/Final Project"
zip -r ivor-hospital-m3.zip . -x ".git/*" "*.DS_Store" "milestone3/.env"
ls -lh ivor-hospital-m3.zip
```

Submit `ivor-hospital-m3.zip` and the updated `milestone2/Project_Report.docx` to Google Classroom by 2026-05-10.

---

## Self-Review (added 2026-05-07)

1. **Spec coverage** — every spec section maps to a task:
   - Section 2 (Architecture) → Tasks 3–7
   - Section 3 (CRUD pattern) → Tasks 8–19
   - Section 4 (Schema additions + 3 forms) → Tasks 2, 20, 21, 22
   - Section 5 (12 reports) → Tasks 23–29 + Task 30 (queries.sql)
   - Section 6 (Error handling) → covered by `friendly_db_error()` in helpers.php (Task 4) + per-page try/catch in all CRUD tasks
   - Section 7 (Cross-platform setup) → Task 33 (README)
   - Section 8 (Demo flow) → Task 36
   - Section 9 (Acceptance criteria) → Tasks 31, 32 (tests), 33 (README), 34 (report doc), 35 (ER doc), 36 (dry-run)
   - Section 10 (Out-of-scope) → not required to implement

2. **Placeholder scan** — no TBD/TODO/"implement later"/"add appropriate error handling" patterns found. SQL bodies are complete. PHP code blocks are runnable as written.

3. **Type/name consistency** — `validate_*` naming, table names, PK column names match across tasks. `as_date()`, `h()`, `friendly_db_error()` defined in Task 4 and used identically downstream. `validate_treatment_record` second-arg `$require_treatment_no` documented at site of use.

4. **Ambiguity check** — Task 17's `treatment_records.edit.php` does not allow changing the composite PK (only TreatmentDate, TreatmentID, DoctorStaffNo) — explicit. Task 19 explicitly drops `edit.php` because the PK covers most columns. Task 16's junction also drops `edit.php` for the same reason.

No issues found requiring fixes.
