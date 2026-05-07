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
