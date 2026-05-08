"""One-shot DB bootstrap: applies M2 DDL+data, then M3 schema additions.

Reads connection params from milestone3/.env (or shell environment).

Usage:  python3 milestone3/bootstrap_db.py
        python  milestone3\\bootstrap_db.py    (Windows)
"""
import os
import re
import sys
from pathlib import Path

import pymssql

ROOT = Path(__file__).resolve().parent          # milestone3/
PROJECT = ROOT.parent                           # repo root

sys.path.insert(0, str(ROOT))
from run_schema_additions import load_env, conn_kwargs, split_batches


M2_SCRIPTS = [
    PROJECT / 'milestone2' / '01_ddl.sql',
    PROJECT / 'milestone2' / '02_data.sql',
]
M3_SCRIPTS = [
    ROOT / '00_schema_additions.sql',
    ROOT / '00_seed_additions.sql',
]


def run(path: Path) -> None:
    print(f'\n== {path.relative_to(PROJECT)} ==')
    if not path.is_file():
        print(f'  [ERROR] file not found: {path}')
        sys.exit(1)
    sql = path.read_text(encoding='utf-8')
    conn = pymssql.connect(**conn_kwargs(), autocommit=True)
    cur = conn.cursor()
    for i, batch in enumerate(split_batches(sql), 1):
        try:
            cur.execute(batch)
        except pymssql.Error as e:
            print(f'  [ERROR] batch {i}: {e}')
            sys.exit(1)
    conn.close()
    print('  ok')


def main() -> None:
    load_env()
    print('--- M2: schema + seed ---')
    for s in M2_SCRIPTS:
        run(s)
    print('\n--- M3: schema additions + backfill ---')
    for s in M3_SCRIPTS:
        run(s)
    print('\nBootstrap complete. The IVORHospital database is ready.')


if __name__ == '__main__':
    main()
