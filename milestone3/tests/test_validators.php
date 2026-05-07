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
check('v_int valid',     [42, null],                                  v_int('42', 'x'));
check('v_int empty req', [null, 'x is required'],                     v_int('', 'x'));
check('v_int empty opt', [null, null],                                v_int('', 'x', false));
check('v_int alpha',     [null, 'x must be an integer'],              v_int('abc', 'x'));

echo "v_str:\n";
check('v_str valid',     ['hi', null],                                 v_str('hi', 'x', 50));
check('v_str trim',      ['hi', null],                                 v_str('  hi  ', 'x', 50));
check('v_str over max',  [null, 'x must be ≤ 3 characters'],           v_str('xyzw', 'x', 3));
check('v_str empty req', [null, 'x is required'],                      v_str('', 'x', 50));
check('v_str empty opt', ['', null],                                   v_str('', 'x', 50, false));

echo "v_date:\n";
check('v_date valid',  ['2026-01-15', null],                           v_date('2026-01-15', 'd'));
check('v_date wrong',  [null, 'd must be YYYY-MM-DD'],                 v_date('2026-13-01', 'd'));
check('v_date format', [null, 'd must be YYYY-MM-DD'],                 v_date('15/01/2026', 'd'));

echo "v_in:\n";
check('v_in valid',     ['A', null],                                                       v_in('A', 'g', ['A','B','C','D','F']));
check('v_in invalid',   [null, 'g must be one of: A, B, C, D, F'],                         v_in('X', 'g', ['A','B','C','D','F']));

echo "\n$failures failures\n";
exit($failures > 0 ? 1 : 0);
