# Milestone 3 Design — IVOR Hospital Frontend & Backend

**Project:** FAST-NUCES CS204 Database Lab — IVOR Paine Memorial Hospital
**Milestone:** 3 of 3 (Forms, Reports, Backend, integrated DB)
**Date authored:** 2026-05-07
**Submission deadline:** 2026-05-10
**Stack:** PHP (PDO) + plain HTML/CSS, against the existing Azure SQL Edge container.

---

## 1. Goals & Scope

Deliver the milestone 3 portion of the project:

- A PHP web application providing **full CRUD on every entity** of the M2 schema (13 tables).
- The **three manual records** from the spec rebuilt as digital forms: Patient Record, Ward Record, Consultant Team Record.
- The **twelve reports / queries** listed in the spec, each as its own page (queries 9, 10, 11 take user input).
- **Cross-platform runnability:** identical PHP code runs on the current macOS (ARM64) dev machine *and* on a Windows submission/demo machine.
- An updated project report containing screenshots of forms/reports, the 12 query listings, and a description of the additive schema changes M3 introduces.

Out of scope: authentication, role-based access, AJAX, real-time updates, mobile responsiveness, deployment beyond `php -S`.

---

## 2. Architecture

### 2.1 Top-level decisions

| Decision | Choice | Rationale |
|---|---|---|
| PHP server | `php -S localhost:8000 -t milestone3/public` | Zero config; same command on both OSes. |
| DB driver | PDO with `dblib` (Mac/Linux via FreeTDS) or `sqlsrv` (Windows native) selected by `DB_DRIVER` env var | Identical PDO API on top — application code is byte-for-byte portable. |
| DB host | Existing Azure SQL Edge Docker container on macOS; SQL Server Express *or* the same Docker image on Windows | TDS protocol on the wire is identical. |
| Page structure | Folder-per-entity, shared `includes/`, no router | Each URL maps 1:1 to a file. Easy to demo and explain to the TA. |
| Auth | None | Not required by the spec; conserves the time budget. |
| Styling | Hand-written CSS (~100 lines), no framework | Matches "simple HTML, CSS" brief; no internet dependency at demo. |
| Reports interactivity | Filter forms only on Q9, Q10, Q11 | Spec explicitly requires inputs for those three. |

### 2.2 Repo layout

```
Final Project/
├── milestone2/                      (locked — DDL/data, untouched)
│   ├── 01_ddl.sql
│   ├── 02_data.sql
│   ├── 03_verify.sql
│   ├── run_scripts.py
│   └── Project_Report.docx          (extended in M3 with new section)
├── milestone3/
│   ├── 00_schema_additions.sql      (additive ALTERs + new table; idempotent)
│   ├── 00_seed_additions.sql        (backfill DateAdmitted, DateJoinedTeam, prev experience)
│   ├── run_schema_additions.py      (one-shot runner; uses pymssql like M2)
│   ├── queries.sql                  (the 12 queries as standalone runnable SQL)
│   ├── README.md                    (setup for macOS + Windows)
│   ├── config/
│   │   └── .env.example             (DB_DRIVER, DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS)
│   ├── includes/
│   │   ├── db.php                   PDO factory; cross-platform DSN
│   │   ├── header.php               <head>, top nav, opens main wrapper
│   │   ├── footer.php               closes main wrapper
│   │   ├── helpers.php              h(), redirect(), flash(), as_date(), require_post()
│   │   └── validators.php           per-entity [$cleaned, $errors] = validate_X($input)
│   └── public/
│       ├── index.php                Dashboard — links to entities, forms, reports
│       ├── assets/
│       │   └── style.css            single stylesheet
│       ├── specialties/             list / new / edit / delete
│       ├── wards/                   list / new / edit / delete / detail   ← Ward Record form
│       ├── beds/                    list / new / edit / delete
│       ├── care_units/              list / new / edit / delete
│       ├── nurses/                  list / new / edit / delete
│       ├── consultants/             list / new / edit / delete
│       ├── doctors/                 list / new / edit / delete / detail   ← Consultant Team form
│       ├── patients/                list / new / edit / delete / detail   ← Patient Record form
│       ├── complaints/              list / new / edit / delete
│       ├── treatments/              list / new / edit / delete
│       ├── patient_complaints/      list / new / delete                   (junction; no edit)
│       ├── treatment_records/       list / new / edit / delete
│       ├── performance_reviews/     list / new / edit / delete
│       └── reports/
│           ├── q01_consultant_teams.php
│           ├── q02_ward_overview.php
│           ├── q03_patient_complaints_treatments.php
│           ├── q04_jh_patients_carenurse.php
│           ├── q05_unique_specialty_consultants.php
│           ├── q06_complaint_treatment_doctor_history.php
│           ├── q07_patients_multi_complaints.php
│           ├── q08_patients_grouped_treatment_complaint.php
│           ├── q09_doctor_performance_history.php       (filter: doctor)
│           ├── q10_patient_full_medical.php             (filter: patient)
│           ├── q11_treatments_for_complaint_daterange.php (filter: complaint + dates)
│           └── q12_position_counts.php
├── docs/superpowers/
│   ├── specs/2026-05-07-milestone3-design.md           (this file)
│   └── plans/                                           (writing-plans output goes here)
├── ER_Diagram_and_Schema.md                            (updated to reflect schema additions)
└── SP26_CS_Database_Lab_Project.docx                   (the assignment brief)
```

`milestone2/` is not touched except for `Project_Report.docx`, which gains an M3 section.

### 2.3 Database access layer

`includes/db.php` exposes `db()`, returning a singleton PDO. Driver selection comes from `DB_DRIVER` env var, falling back to `sqlsrv` on Windows and `dblib` elsewhere.

```php
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;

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

**All queries use prepared statements with bound parameters.** No string interpolation into SQL. This kills SQL injection and stays driver-agnostic.

**Date normalization** (only place dblib/sqlsrv difference leaks into application code):

```php
function as_date(mixed $v): ?string {
    if ($v === null || $v === '') return null;
    if ($v instanceof DateTimeInterface) return $v->format('Y-m-d');
    return substr((string)$v, 0, 10);   // dblib returns "2026-01-05 00:00:00.000"
}
```

Every view renders dates through `as_date($row['…'])` so the output is identical on both drivers.

---

## 3. CRUD pattern (uniform across the 13 entities)

Each entity follows the same four-page template. After the first one is written, the rest are near-mechanical.

### 3.1 `list.php`

Selects all rows (with display joins where the FK key alone is uninformative — e.g., `Patient.WardName` shown as the ward name plus its specialty) and renders an HTML table. Each row has View (where applicable), Edit, Delete actions. A "+ New X" button at the top.

### 3.2 `new.php` and `edit.php`

Both render a shared per-entity partial `_form.php`. The partial reads `$row` (empty array on new, prefilled on edit) and renders fields. On POST:

1. Read input.
2. Validate via `validate_<entity>($input)` from `includes/validators.php` — returns `[$cleaned, $errors]`.
3. If errors: re-render the form with red inline messages, no commit.
4. If clean: prepared INSERT or UPDATE, then `redirect('list.php')` with a success flash.

**FK fields render as `<select>`** populated from the referenced table at page render. Small dataset → static dropdowns are fine. Server-side validation re-checks every FK value exists before commit.

**Cross-table consistency rule** for `Patient`: server enforces `CareUnit.WardName == Patient.WardName` on submit (the spec's "patient's care unit must belong to patient's ward" rule).

### 3.3 `delete.php`

POST-only, idempotent. Confirms with a JS `confirm()` dialog client-side. On the server: validates the PK, runs `DELETE`, redirects to `list.php` with a flash. FK violations (e.g., trying to delete a ward that still has beds) are caught from `PDOException` and surfaced as a friendly message naming the dependent table.

### 3.4 Composite-PK entities

`patient_complaints`, `treatment_records`, `performance_reviews` carry composite PKs. Their URLs include every PK column:

```
edit.php?patient=1001&complaint=2&treatment_no=1
delete.php?consultant=101&doctor=301&review_date=2025-06-30
```

`patient_complaints` is a pure junction with no non-PK columns — there's nothing to edit, so it has list / new / delete only.

`treatment_records.new.php` auto-computes `TreatmentNo = MAX(TreatmentNo) + 1` for the chosen `(PatientNo, ComplaintID)` pair on submit. The user never types this field.

---

## 4. The three detail forms

Each is a `detail.php` page taking the manual record's input field as a URL parameter and rendering the spec's exact layout, populated from joins on that key.

### 4.1 Schema additions required

The spec asks for fields that don't exist in the M2 schema. Three additive changes, captured in `milestone3/00_schema_additions.sql`:

| Field | Required by | Change |
|---|---|---|
| `PATIENT.DateAdmitted DATE NULL` | Ward Record's "Date Admitted" column | `ALTER TABLE PATIENT ADD DateAdmitted DATE NULL` |
| `DOCTOR.DateJoinedTeam DATE NULL` | Consultant Team Record's "Date joined team" header field | `ALTER TABLE DOCTOR ADD DateJoinedTeam DATE NULL` |
| New table `DOCTOR_PREV_EXPERIENCE` | Consultant Team Record's "Previous Experience" sub-table; also Q6's "experience history of the doctor" | `CREATE TABLE DOCTOR_PREV_EXPERIENCE (StaffNo, FromDate, ToDate, Position, Establishment, PK on (StaffNo, FromDate, Position, Establishment), FK StaffNo → DOCTOR)` |

Both ALTERs are **idempotent** — they check `INFORMATION_SCHEMA.COLUMNS` before adding. The CREATE TABLE checks `INFORMATION_SCHEMA.TABLES`. Safe to re-run on an already-migrated DB.

`milestone3/00_seed_additions.sql` provides plausible synthetic backfill for the 30 existing patients, 12 doctors, and 2–4 prior-experience rows per doctor.

The `ER_Diagram_and_Schema.md` and `milestone2/Project_Report.docx` are both updated to reflect these additions.

### 4.2 Form 1: Patient Record (`patients/detail.php?id=<PatientNo>`)

| Section | Content | SQL source |
|---|---|---|
| Header right column | Doctor No, Doctor Name, Consultant Name (the doctor's consultant) | `PATIENT → DOCTOR → CONSULTANT` |
| Header left column | Patient Name, DOB | `PATIENT` |
| Medical History table | Complaint Code, Treatment Code, Doctor (treating doctor of the row, not the patient's primary), Date Treatment Started, Date Treatment Ended | `PATIENT_COMPLAINT → TREATMENT_RECORD → TREATMENT, DOCTOR` |

Date-Started = `TreatmentRecord.TreatmentDate` of that row.
Date-Ended = `TreatmentDate` of the *next* `TreatmentNo` for the same `(PatientNo, ComplaintID)` if any, else `"ongoing"`.

### 4.3 Form 2: Ward Record (`wards/detail.php?ward=<WardName>`)

Input is a `<select>` of ward names ("List Item" per spec). The page renders:

| Section | Content |
|---|---|
| Header | Ward Name, Specialty Name |
| Sisters | Day Sister name, Night Sister name (each: `Position` lookup in `NURSE`) |
| Nurse lists | Comma-separated lists of staff nurses and non-registered nurses on this ward |
| Patient Information table | Patient No, Patient Name, Care Unit, Bed No, Consultant (via patient's doctor), Date Admitted |

### 4.4 Form 3: Consultant Team Record (`doctors/detail.php?id=<DoctorStaffNo>`)

Input is "Staff No" — the doctor's staff number (the spec frames this as a record the *consultant* keeps about *each doctor on their team*).

| Section | Content |
|---|---|
| Header | Staff No, Doctor Name |
| Sub-header | Position, Date joined team |
| Previous Experience table | From Date, To Date, Position, Establishment (rows from `DOCTOR_PREV_EXPERIENCE`) |
| Progress table | Date, Performance Grade (rows from `PERFORMANCE_REVIEW` for this doctor) |

---

## 5. The twelve reports

All committed both as raw SQL in `milestone3/queries.sql` (the spec deliverable) and as PHP report pages in `public/reports/` (for the demo). Each PHP page calls a single PDO statement, foreach-renders the result rows, and prints the SQL it ran inside a collapsible `<details>` block at the bottom.

| # | Report | Filter inputs | Key SQL shape |
|---|---|---|---|
| 1 | Consultants and team doctors | none | `CONSULTANT ⋈ SPECIALTY ⋈ DOCTOR`, ordered by consultant |
| 2 | Wards with sisters, care units, head nurses | none | `WARD ⋈ SPECIALTY ⋈ NURSE (sisters) ⋈ CARE_UNIT ⋈ NURSE (head)` |
| 3 | Patients + complaints + treatments + dates | none | `PATIENT ⋈ PATIENT_COMPLAINT ⋈ COMPLAINT ⋈ TREATMENT_RECORD ⋈ TREATMENT, DOCTOR` |
| 4 | Junior housemen + their patients + the staff nurse heading the patient's care unit | none | `WHERE Doctor.Position = 'jh'` then `⋈ PATIENT ⋈ CARE_UNIT ⋈ NURSE (head)` |
| 5 | Consultants whose specialty is unique | none | `GROUP BY SpecialtyID HAVING COUNT(*) = 1`, joined back to consultant |
| 6 | Complaints + treatments + experience history of the treating doctor | none | `TREATMENT_RECORD ⋈ COMPLAINT ⋈ TREATMENT ⋈ DOCTOR ⋈ DOCTOR_PREV_EXPERIENCE` (multiple rows per complaint/treatment when the treating doctor has multiple prior roles) |
| 7 | Patients with > 1 complaint and their treatments | none | `HAVING COUNT(DISTINCT ComplaintID) > 1`, then join to treatments |
| 8 | Patients grouped by treatment within complaint | none | `ORDER BY ComplaintID, TreatmentID, PatientNo` |
| 9 | Performance history for a particular doctor | doctor `<select>` | `PERFORMANCE_REVIEW WHERE DoctorStaffNo = ?` |
| 10 | Full medical details for a particular patient | patient `<select>` | Composite of patient header + complaints + every treatment |
| 11 | Treatments for a complaint between two dates, ordered by treatment | complaint `<select>`, start date, end date | `WHERE ComplaintID = ? AND TreatmentDate BETWEEN ? AND ? ORDER BY TreatmentID` |
| 12 | Position counts across all staff | none | `UNION ALL` over Doctor/Nurse/Consultant positions (consultants contribute the literal `'consultant'` since the role is implicit in their entity), then `GROUP BY position` |

---

## 6. Error handling

- **DB connection failure:** `db()` throws `PDOException` → `header.php` top-level try/catch renders a "Database unavailable" page. No silent fallback.
- **Validation errors:** form re-renders inline. Nothing committed until clean.
- **FK / unique-constraint violation on submit:** `PDOException` caught at the action layer, surfaced as a friendly message ("this nurse is still assigned to a care unit — reassign first"). Original error class logged for debug.
- **Missing IDs:** `detail.php?id=99999` → "Patient 99999 not found" with a back link, HTTP 404.
- **No retries, no fallbacks** — fail loudly. A hospital app silently swallowing errors is worse than crashing.
- **Output escaping:** `h()` (alias for `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`) used on every variable rendered into HTML. No raw `$row['…']` interpolations.

---

## 7. Cross-platform setup

`milestone3/README.md` ships with two parallel setup blocks.

**macOS (current dev machine):**
```bash
brew install php freetds                  # one-time
docker start ivor-sql-edge                # existing container
cp milestone3/config/.env.example milestone3/.env
python milestone2/run_scripts.py          # M2 DDL + data (if not already loaded)
python milestone3/run_schema_additions.py # M3 schema additions + backfill
php -S localhost:8000 -t milestone3/public
```

**Windows:**
```bat
:: One-time: install PHP from windows.php.net (zip), add to PATH
:: Drop php_pdo_sqlsrv.dll + php_sqlsrv.dll into php\ext\, enable in php.ini
:: SQL Server: Docker Desktop with the SQL Edge image, or SQL Server Express native
copy milestone3\config\.env.example milestone3\.env
:: Edit .env: set DB_DRIVER=sqlsrv
python milestone2\run_scripts.py
python milestone3\run_schema_additions.py
php -S localhost:8000 -t milestone3/public
```

Open `http://localhost:8000` in either case.

---

## 8. Demo flow

1. Open `index.php` — dashboard with section nav (Entities, Forms, Reports).
2. **Entity CRUD walkthrough**: pick PATIENT — list, new (admit a patient), edit, delete; show one round-trip.
3. **The three forms** — pull up Patient #1001, Ward "Ortho Ward A", Doctor #301; each renders the full manual record from real DB rows.
4. **Twelve reports** — click through Q1–Q12; for Q9/Q10/Q11 demonstrate the filter form (e.g., treatments for "Heart Failure" between 2026-01-01 and 2026-02-28).
5. **Show the SQL** — open the collapsible `<details>` on a report page to prove the query is real.
6. **Cross-platform note** — mention the `.env` `DB_DRIVER` switch lets the same code run unchanged on Windows.

---

## 9. Acceptance criteria

- [ ] All 13 entities have working list / new / edit / delete pages, and composite-PK ones round-trip correctly.
- [ ] FK dropdowns populated; server validates FK values + the `Patient.CareUnit ⊂ Patient.Ward` rule.
- [ ] All 3 manual records render exactly the layout shown in the spec, populated from real DB rows.
- [ ] All 12 queries return correct, non-empty results against the M2 seed data; Q9/Q10/Q11 have filter forms.
- [ ] Schema additions migration script is idempotent (safe to re-run) and includes a small backfill for existing rows.
- [ ] `milestone3/queries.sql` contains all 12 queries as standalone, runnable SQL — mirrors what the report pages execute.
- [ ] `milestone2/Project_Report.docx` extended with an M3 section: forms screenshots, the 12 query SQL listings, schema-additions rationale.
- [ ] `ER_Diagram_and_Schema.md` updated for the schema additions.
- [ ] End-to-end dry-run completed against a fresh DB before submission — every link from `index.php` reachable, no PHP errors, all forms accept valid input and reject invalid input.
- [ ] App runs on macOS via `php -S` with `DB_DRIVER=dblib`; documented Windows path uses `DB_DRIVER=sqlsrv`.
- [ ] No SQL injection vectors — every query parameterized, every output `htmlspecialchars`-escaped.
- [ ] README walks a fresh user from clone → working app in < 10 min on either OS.

---

## 10. Out-of-scope (deferred / explicitly not building)

- Authentication, sessions, role-based access.
- AJAX or any JS framework.
- Cascading dropdowns (e.g., "show only care units for the selected ward" on the Patient form). Server-side validation enforces consistency at submit time instead.
- Mobile / responsive layout.
- Real backend hosting; `php -S` is the dev and demo server.
- Soft deletes / audit trails.
