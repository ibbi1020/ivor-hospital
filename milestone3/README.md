# IVOR Hospital — Milestone 3

PHP web application implementing CRUD over all 14 entities of the IVOR DB,
the 3 manual record forms, and the 12 reports specified in the project brief.
Runs against the existing milestone-2 SQL Server schema, with two
cross-platform driver paths:

| Platform | PHP driver | DB instance |
|---|---|---|
| macOS / Linux | `pdo_dblib` (FreeTDS) | Azure SQL Edge in Docker |
| Windows | `pdo_sqlsrv` (Microsoft) | SQL Server Express *or* Docker (Azure SQL Edge / SQL Server) |

Application code is byte-for-byte identical across platforms — only the
DSN differs, and that's chosen at runtime by `DB_DRIVER` in `milestone3/.env`.

Spec: `../docs/superpowers/specs/2026-05-07-milestone3-design.md`

---

## macOS (ARM64 / Intel) setup

```bash
# 1. Prerequisites
brew install php freetds python@3.12
pip3 install pymssql

# 2. Verify pdo_dblib is loaded by Homebrew PHP
php -m | grep pdo_dblib       # if missing: pecl install pdo_dblib

# 3. Start a SQL Server container (Azure SQL Edge for ARM Macs)
#    The image is pre-built; start an existing container or create one:
docker run -d --name mssql_lab \
  -e ACCEPT_EULA=Y -e MSSQL_SA_PASSWORD='YourStrong!Passw0rd' \
  -p 14333:1433 mcr.microsoft.com/azure-sql-edge:latest
docker start mssql_lab

# 4. Configure env (defaults already match the container above)
cp milestone3/config/.env.example milestone3/.env

# 5. Bootstrap: apply M2 DDL + data, then M3 schema additions
python3 milestone3/bootstrap_db.py

# 6. Run the dev server
php -S localhost:8000 -t milestone3/public
```

Open <http://localhost:8000>.

---

## Windows setup

The same code runs on Windows by switching `DB_DRIVER=sqlsrv` and using
Microsoft's `pdo_sqlsrv` extension. Two parts: the SQL Server tier, then PHP.

### 1. Install the SQL Server tier (pick one)

**Option A: SQL Server Express (recommended for native Windows)**

1. Download SQL Server Express from <https://www.microsoft.com/sql-server/sql-server-downloads>
2. Run the installer → choose **Basic** install → finish.
3. Install **SQL Server Management Studio (SSMS)** if you want a GUI.
4. **Enable mixed-mode auth** so the `SA` login works:
   - Open SSMS, connect via Windows auth.
   - Right-click the server → *Properties* → *Security* → select
     **SQL Server and Windows Authentication mode** → OK.
   - Expand *Security* → *Logins* → right-click `sa` → *Properties* →
     set a password (e.g. `YourStrong!Passw0rd`), un-check *Login is
     disabled* on the *Status* page → OK.
   - Restart the SQL Server service in *SQL Server Configuration Manager*.
5. **Enable TCP/IP on port 1433:**
   - *SQL Server Configuration Manager* → *SQL Server Network Configuration*
     → *Protocols for SQLEXPRESS* → enable **TCP/IP**.
   - *TCP/IP Properties* → *IP Addresses* tab → scroll to *IPAll* →
     set **TCP Port** to `1433` → OK.
   - Restart the *SQL Server (SQLEXPRESS)* service.

**Option B: Docker Desktop with Azure SQL Edge** (same image as macOS)

```bat
:: Run in PowerShell or cmd after installing Docker Desktop:
docker run -d --name mssql_lab ^
  -e ACCEPT_EULA=Y -e MSSQL_SA_PASSWORD="YourStrong!Passw0rd" ^
  -p 14333:1433 mcr.microsoft.com/azure-sql-edge:latest
```

### 2. Install PHP for Windows + the `sqlsrv` driver

```bat
:: 1. Download "VS17 x64 Non Thread Safe" PHP 8.x zip from:
::    https://windows.php.net/download/
::    Extract to C:\php  and add C:\php to PATH
::    (System Properties -> Environment Variables -> Path)

:: 2. Download Microsoft sqlsrv DLLs from:
::    https://learn.microsoft.com/sql/connect/php/download-drivers-php-sql-server
::    Pick the version matching your PHP (e.g. 5.12 for PHP 8.3, NTS, x64).
::    From the package, copy these two files into C:\php\ext\ :
::      php_pdo_sqlsrv_8x_nts_x64.dll
::      php_sqlsrv_8x_nts_x64.dll

:: 3. Install ODBC Driver 18 for SQL Server (sqlsrv depends on it):
::    https://learn.microsoft.com/sql/connect/odbc/download-odbc-driver-for-sql-server

:: 4. Create a php.ini if not present:
copy C:\php\php.ini-development C:\php\php.ini

:: 5. Edit C:\php\php.ini and add (or uncomment) these lines under [PHP]:
::      extension_dir = "ext"
::      extension = pdo_sqlsrv
::      extension = sqlsrv

:: 6. Verify both extensions load:
php -m | findstr sqlsrv
:: Expected output:
::   pdo_sqlsrv
::   sqlsrv
```

### 3. Install Python + pymssql (for the bootstrap script)

```bat
:: Install Python 3 from https://www.python.org/downloads/  (check "Add to PATH")
pip install pymssql
```

### 4. Configure env, bootstrap, run

```bat
:: 1. Copy and edit the env file
copy milestone3\config\.env.example milestone3\.env

:: 2. Open milestone3\.env in Notepad and set:
::      DB_DRIVER=sqlsrv
::      DB_HOST=localhost
::      DB_PORT=1433              (or 14333 if using the Docker option)
::      DB_NAME=IVORHospital
::      DB_USER=SA
::      DB_PASS=YourStrong!Passw0rd

:: 3. Bootstrap the database (creates IVORHospital + applies M2 + M3)
python milestone3\bootstrap_db.py

:: 4. Run the dev server
php -S localhost:8000 -t milestone3/public
```

Open <http://localhost:8000>.

---

## Layout

```
milestone3/
├── 00_schema_additions.sql      ALTERs + DOCTOR_PREV_EXPERIENCE table (idempotent)
├── 00_seed_additions.sql        Backfill DateAdmitted, DateJoinedTeam, prev experience
├── bootstrap_db.py              One-shot: applies M2 DDL+data, then M3 additions
├── run_schema_additions.py      M3-only re-runnable migration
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

## Demo paths

1. <http://localhost:8000/> — dashboard with row counts.
2. CRUD walkthrough on Patients (`/patients/list.php`).
3. The three forms (use the searchable combobox to find the patient/doctor):
   - <http://localhost:8000/patients/detail.php> — Patient Record (combobox)
   - <http://localhost:8000/wards/detail.php> — Ward Record (ward dropdown)
   - <http://localhost:8000/doctors/detail.php> — Consultant Team Record (combobox)
4. The 12 reports under <http://localhost:8000/reports/>. Q9, Q10, Q11
   take filter inputs.
5. Click "SQL" `<details>` on any report to see the underlying query.

## Tests

**macOS / Linux:**

```bash
# Unit tests (pure functions)
php milestone3/tests/test_validators.php
# Expected: 0 failures

# Smoke test (boot dev server first, then probe ~34 URLs)
php -S localhost:8000 -t milestone3/public &
python3 milestone3/tests/smoke.py
pkill -f 'php -S localhost:8000'
# Expected: 0 failures
```

**Windows:**

```bat
:: Unit tests
php milestone3\tests\test_validators.php

:: Smoke test — start the dev server in a separate window first:
start "ivor-dev" php -S localhost:8000 -t milestone3/public
python milestone3\tests\smoke.py
:: Close the "ivor-dev" window when done.
```

## Troubleshooting

| Symptom | Cause / Fix |
|---|---|
| `could not find driver` | `pdo_dblib` (Mac) or `pdo_sqlsrv` (Windows) not loaded; check `php -m`. On Windows, also confirm `extension_dir = "ext"` and that ODBC Driver 18 is installed. |
| Dates render with time component | `as_date()` not used in the view — wrap the value. |
| `Login failed for user 'SA'` | Update `DB_PASS` in `milestone3/.env` to match the running container / SQL Express SA password. |
| `Adaptive Server connection failed` / `TDS server is unavailable` | DB not running, or `DB_HOST` / `DB_PORT` wrong. Verify with `nc -vz localhost 1433` (Mac) or `Test-NetConnection localhost -Port 1433` (PowerShell). |
| Windows: `SQLSTATE[IMSSP]: This extension requires the Microsoft ODBC Driver` | Install ODBC Driver 18 for SQL Server (link in the Windows section). |
| Windows: SQL Server Express won't accept TCP connections | TCP/IP protocol disabled — re-enable in *SQL Server Configuration Manager*, restart the service. |
| Windows: `pip install pymssql` fails to build | Use a pre-built wheel: `pip install --only-binary=:all: pymssql` (newer Python may need `pymssql>=2.3`). |
| `FOREIGN KEY constraint` on delete | Other rows still reference this; the friendly message identifies the case. |
