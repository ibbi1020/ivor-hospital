"""Run M3 schema additions + seed against the configured SQL Server.

Connection params come from milestone3/.env (or the shell environment).
"""
import os
import re
import sys
from pathlib import Path

import pymssql

ROOT = Path(__file__).resolve().parent  # milestone3/


def load_env() -> None:
    env_path = ROOT / '.env'
    if not env_path.is_file():
        return
    for line in env_path.read_text().splitlines():
        s = line.strip()
        if not s or s.startswith('#') or '=' not in s:
            continue
        k, v = s.split('=', 1)
        os.environ.setdefault(k.strip(), v.strip())


def conn_kwargs() -> dict:
    return dict(
        server=os.environ.get('DB_HOST', 'localhost'),
        port=int(os.environ.get('DB_PORT', '1433')),
        user=os.environ.get('DB_USER', 'SA'),
        password=os.environ.get('DB_PASS', ''),
        tds_version='7.4',
    )


def split_batches(sql: str) -> list[str]:
    return [b.strip() for b in re.split(r'^\s*GO\s*$', sql, flags=re.M | re.I) if b.strip()]


def run(path: Path) -> None:
    print(f'\n== {path.name} ==')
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
    for name in ('00_schema_additions.sql', '00_seed_additions.sql'):
        run(ROOT / name)
    print('\nM3 schema additions applied.')


if __name__ == '__main__':
    main()
