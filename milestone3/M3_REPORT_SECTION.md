# Milestone 3 — Frontend & Backend (M3 Section for Project_Report.docx)

> Paste this section into `milestone2/Project_Report.docx` after the existing
> M1+M2 content. All screenshots are in `milestone3/screenshots/`.

## 1. Overview

Milestone 3 delivers a PHP web application providing **full CRUD on every entity** of the IVOR DB (14 entities total), the **three manual record forms** specified in the brief (Patient Record, Ward Record, Consultant Team Record), and the **twelve reports / queries** required. The application runs identically on macOS (FreeTDS / `pdo_dblib`) and Windows (Microsoft `pdo_sqlsrv`) by selecting the driver via the `DB_DRIVER` environment variable.

**Tech:** PHP 8 (`php -S` dev server), PDO with prepared statements, plain HTML + ~100 lines of hand-written CSS, no auth, against the same Azure SQL Edge container used in M2.

## 2. Schema Additions

Three additive changes were introduced in M3 to satisfy the spec's manual-record forms. All are idempotent (guarded by `INFORMATION_SCHEMA` checks) and applied by `milestone3/00_schema_additions.sql` + `milestone3/00_seed_additions.sql`.

| Field / Table | Purpose |
|---|---|
| `PATIENT.DateAdmitted DATE NULL` | Required by the **Ward Record** form's "Date Admitted" column |
| `DOCTOR.DateJoinedTeam DATE NULL` | Required by the **Consultant Team Record** header field |
| New table `DOCTOR_PREV_EXPERIENCE(StaffNo, FromDate, ToDate, Position, Establishment)` | Required by the **Consultant Team Record** form's "Previous Experience" sub-table; also referenced by Q6 |

These additions do not change any existing M2 table semantics.

## 3. Architecture

```
milestone3/
├── 00_schema_additions.sql      additive migration (idempotent)
├── 00_seed_additions.sql        backfill for the new columns/table
├── run_schema_additions.py      pymssql runner that reads .env
├── queries.sql                  all 12 spec queries as standalone runnable SQL
├── tests/
│   ├── test_validators.php      validator unit tests
│   └── smoke.py                 ~34-URL HTTP smoke test
├── config/.env.example          DB_DRIVER, DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS
├── includes/
│   ├── db.php                   cross-platform PDO factory
│   ├── helpers.php              h(), as_date(), redirect(), flash, friendly_db_error
│   ├── validators.php           v_int / v_str / v_date / v_in / v_fk + 14 entity validators
│   ├── header.php / footer.php  shared layout
└── public/
    ├── index.php                dashboard
    ├── assets/style.css         single stylesheet
    ├── <14 entity folders>/     list / new / edit / delete / _form.php each
    └── reports/                 q01–q12 (Q9, Q10, Q11 take user input)
```

## 4. Forms (Manual records digitised)

### Form 1 — Patient Record (`patients/detail.php`)
Input: Patient No. Header shows Doctor No, Doctor Name, Consultant; below are Patient Name, DOB, Address, Date Admitted. The Medical History table lists Complaint Code, Treatment Code, Doctor, Date Started, Date Ended (computed as the next treatment's date for the same complaint, or "ongoing" if last).

**[ Insert screenshot: `milestone3/screenshots/form1_patient_record.png` ]**

### Form 2 — Ward Record (`wards/detail.php`)
Input: Ward Name (dropdown — "List Item" per spec). Renders Ward Name, Specialty, Day Sister, Night Sister, Staff Nurses list, Non-registered Nurses list, and a Patient Information table with Patient No, Name, Care Unit, Bed, Consultant, Date Admitted.

**[ Insert screenshot: `milestone3/screenshots/form2_ward_record.png` ]**

### Form 3 — Consultant Team Record (`doctors/detail.php`)
Input: Doctor Staff No. Header shows Staff No, Name, Position, Date joined team, Consultant. Two tables follow: Previous Experience (From / To / Position / Establishment) and Progress (Date / Performance Grade) from PERFORMANCE_REVIEW.

**[ Insert screenshot: `milestone3/screenshots/form3_consultant_team.png` ]**

## 5. CRUD Pages (all 14 entities)

Every entity follows the same five-file template (`list.php`, `new.php`, `edit.php`, `delete.php`, `_form.php`). Each page uses prepared statements via PDO; all FK fields render as dropdowns populated at page render. Server-side validators check types, required fields, FK existence, and cross-table consistency rules (e.g., a patient's chosen Care Unit must belong to the patient's Ward).

**[ Insert screenshot: `milestone3/screenshots/01_patients_list.png` (list view) ]**

**[ Insert screenshot: `milestone3/screenshots/02_patient_edit.png` (edit form with FK dropdowns) ]**

## 6. Reports (12 queries)

All twelve reports are implemented as PHP pages and as standalone SQL in `milestone3/queries.sql`. Each report page exposes its underlying SQL inside a collapsible `<details>` block.

| # | Report | Filter | Screenshot |
|---|---|---|---|
| 1 | Consultants and their team doctors | none | `q01.png` |
| 2 | Wards with sisters, care units, head nurses | none | `q02.png` |
| 3 | Patients + complaints + treatments + dates | none | `q03.png` |
| 4 | Junior housemen + their patients + care-unit head nurse | none | `q04.png` |
| 5 | Consultants with a unique specialty | none | `q05.png` |
| 6 | Complaints + treatments + treating doctor's experience | none | `q06.png` |
| 7 | Patients with > 1 complaint and their treatments | none | `q07.png` |
| 8 | Patients grouped by treatment within complaint | none | `q08.png` |
| 9 | Performance history for a particular doctor | doctor | `q09.png` |
| 10 | Full medical details for a particular patient | patient | `q10.png` |
| 11 | Treatments for a complaint between two dates, ordered by treatment | complaint + dates | `q11.png` |
| 12 | Different positions held by staff and counts per position | none | `q12.png` |

Insert screenshots q01.png through q12.png in their corresponding rows.

## 7. The 12 SQL Queries

The full SQL for each report lives in `milestone3/queries.sql`. (Optionally paste the SQL listings inline here in the report.)

## 8. Cross-Platform Setup

**macOS (ARM64):**
```bash
brew install php freetds
docker start mssql_lab
cp milestone3/config/.env.example milestone3/.env
python3 milestone3/run_schema_additions.py
php -S localhost:8000 -t milestone3/public
```

**Windows:**
```bat
:: Install PHP from windows.php.net, drop php_pdo_sqlsrv.dll into C:\php\ext
copy milestone3\config\.env.example milestone3\.env
:: Edit milestone3\.env: DB_DRIVER=sqlsrv
python milestone3\run_schema_additions.py
php -S localhost:8000 -t milestone3/public
```

The application code is byte-for-byte identical across platforms because it
uses PDO; only the DSN string differs (chosen by `DB_DRIVER` in `.env`).

## 9. Testing

**Unit tests** (`milestone3/tests/test_validators.php`): 14 assertions on the validator helpers (v_int, v_str, v_date, v_in). Run with `php milestone3/tests/test_validators.php` — all PASS.

**Integration smoke test** (`milestone3/tests/smoke.py`): boots `php -S` and probes ~34 URLs (every entity list/new/edit, all 3 forms, all 12 reports, plus 404 cases for missing IDs). Run with `python3 milestone3/tests/smoke.py` — 0 failures.

## 10. Demo Plan

1. Open `http://localhost:8000/` — dashboard with row counts.
2. CRUD walkthrough on Patients (`/patients/list.php`).
3. The three forms via `/patients/detail.php?id=1001`, `/wards/detail.php?ward=Ortho%20Ward%20A`, `/doctors/detail.php?id=301`.
4. The 12 reports under `/reports/`. For Q9/Q10/Q11 use the filter forms.
5. Click "SQL" `<details>` on a report page to show the underlying query.
