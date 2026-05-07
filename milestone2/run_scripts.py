"""Run IVOR Hospital SQL scripts against Docker Azure SQL Edge."""
import pymssql
import re
import sys

CONN_ARGS = dict(server='localhost', port=1433, user='SA',
                 password='IvorHospital2026!', tds_version='7.4')

SCRIPTS = [
    'milestone2/01_ddl.sql',
    'milestone2/02_data.sql',
    'milestone2/03_verify.sql',
]


def split_batches(sql: str) -> list[str]:
    """Split a T-SQL script on GO statements (case-insensitive)."""
    batches = re.split(r'^\s*GO\s*$', sql, flags=re.MULTILINE | re.IGNORECASE)
    return [b.strip() for b in batches if b.strip()]


def run_script(path: str) -> None:
    print(f'\n{"="*60}')
    print(f'Running: {path}')
    print('='*60)
    with open(path, encoding='utf-8') as f:
        sql = f.read()

    batches = split_batches(sql)
    conn = pymssql.connect(**CONN_ARGS, autocommit=True)
    cur = conn.cursor()

    for i, batch in enumerate(batches, 1):
        try:
            cur.execute(batch)
            # Print any result sets (verify script); many batches have none
            try:
                while True:
                    if cur.description:
                        rows = cur.fetchall()
                        if rows:
                            headers = [d[0] for d in cur.description] if cur.description else []
                            print('  ' + ' | '.join(f'{h:<22}' for h in headers))
                            print('  ' + '-' * (25 * len(headers)))
                            for row in rows:
                                print('  ' + ' | '.join(f'{str(v):<22}' for v in row))
                    if not cur.nextset():
                        break
            except pymssql.Error:
                pass
        except pymssql.Error as e:
            print(f'  [ERROR] Batch {i}: {e}')
            sys.exit(1)

    conn.close()
    print(f'  Done.')


for script in SCRIPTS:
    run_script(script)

print('\n\nAll scripts completed successfully.')
