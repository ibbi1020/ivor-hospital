# IVOR Hospital — Milestone 3

PHP web application implementing CRUD over all 14 entities of the IVOR DB plus
the 3 manual record forms and 12 reports specified in the project brief.
Runs against the existing milestone-2 SQL Server schema, with two cross-platform
driver paths (FreeTDS/dblib on macOS/Linux; sqlsrv on Windows).

Spec: `../docs/superpowers/specs/2026-05-07-milestone3-design.md`

## macOS (ARM64) setup

    # 1. Install PHP + FreeTDS
    brew install php freetds

    # 2. Verify pdo_dblib is loaded
    php -m | grep pdo_dblib   # if missing: pecl install pdo_dblib

    # 3. Start your SQL Server container (Docker Desktop)
    docker start mssql_lab    # or whatever name your container uses

    # 4. Configure env (defaults match a fresh Azure SQL Edge container on port 14333)
    cp milestone3/config/.env.example milestone3/.env
    # Edit milestone3/.env if your DB_HOST / DB_PORT / DB_PASS differs.

    # 5. Apply schema (M2 + M3) if not already applied
    python3 -c "
    import sys, re, pymssql, os
    sys.path.insert(0, 'milestone3')
    from run_schema_additions import load_env, conn_kwargs
    load_env()
    for path in ['milestone2/01_ddl.sql', 'milestone2/02_data.sql']:
        sql = open(path).read()
        conn = pymssql.connect(**conn_kwargs(), autocommit=True)
        cur = conn.cursor()
        for b in [x.strip() for x in re.split(r'^\\s*GO\\s*$', sql, flags=re.M|re.I) if x.strip()]:
            cur.execute(b)
        conn.close()
    "
    python3 milestone3/run_schema_additions.py

    # 6. Run
    php -S localhost:8000 -t milestone3/public

Open <http://localhost:8000>.

## Windows setup

    :: 1. Install PHP from https://windows.php.net/download/  (zip)
    ::    Extract to C:\php and add to PATH.

    :: 2. Drop php_pdo_sqlsrv_*.dll and php_sqlsrv_*.dll into C:\php\ext\
    ::    Download from PECL: https://pecl.php.net/package/sqlsrv

    :: 3. In php.ini (C:\php\php.ini), enable:
    ::    extension=pdo_sqlsrv
    ::    extension=sqlsrv

    :: 4. Verify
    php -m | findstr sqlsrv

    :: 5. Install SQL Server: either Docker Desktop with the Azure SQL Edge
    ::    image, or SQL Server Express native install. Then start it.

    :: 6. Apply schema
    python milestone2\run_scripts.py
    python milestone3\run_schema_additions.py

    :: 7. Configure env
    copy milestone3\config\.env.example milestone3\.env
    :: Edit milestone3\.env: set DB_DRIVER=sqlsrv

    :: 8. Run
    php -S localhost:8000 -t milestone3/public

Open <http://localhost:8000>.

## Layout

    milestone3/
    ├── 00_schema_additions.sql      ALTERs + DOCTOR_PREV_EXPERIENCE table (idempotent)
    ├── 00_seed_additions.sql        Backfill DateAdmitted, DateJoinedTeam, prev experience
    ├── run_schema_additions.py      Applies the two SQL scripts via pymssql + .env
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

## Demo paths

1. <http://localhost:8000/> — dashboard with row counts
2. CRUD walkthrough on Patients (`/patients/list.php`)
3. The three forms:
   - <http://localhost:8000/patients/detail.php?id=1001> — Patient Record
   - <http://localhost:8000/wards/detail.php?ward=Ortho%20Ward%20A> — Ward Record
   - <http://localhost:8000/doctors/detail.php?id=301> — Consultant Team Record
4. The 12 reports under <http://localhost:8000/reports/>
5. Click "SQL" `<details>` on any report to see the underlying query.

## Tests

    # Unit tests (pure functions)
    php milestone3/tests/test_validators.php
    # Expected: 0 failures

    # Smoke test (boot dev server first)
    php -S localhost:8000 -t milestone3/public &
    python3 milestone3/tests/smoke.py
    pkill -f 'php -S localhost:8000'
    # Expected: 0 failures across ~34 URL probes

## Troubleshooting

| Symptom | Cause / Fix |
|---|---|
| `could not find driver` | `pdo_dblib` (Mac) or `pdo_sqlsrv` (Windows) not loaded; check `php -m`. |
| Dates render with time component | `as_date()` not used in the view — wrap the value. |
| `Login failed for user 'SA'` | Update `DB_PASS` in `milestone3/.env` to match the running container. |
| `Adaptive Server connection failed` | DB container not running, or `DB_HOST` / `DB_PORT` wrong. |
| `FOREIGN KEY constraint` on delete | Other rows still reference this; the friendly message identifies the case. |
