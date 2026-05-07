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
    $pass = getenv('DB_PASS') ?: '';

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
