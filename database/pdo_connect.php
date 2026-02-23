<?php
// PDO connection helper. Tries ONLINE first, then falls back to LOCAL.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require __DIR__ . '/db_config.php';

function pdo_from_cfg(array $cfg): PDO {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $cfg['host'],
        (int)$cfg['port'],
        $cfg['name']
    );

    return new PDO(
        $dsn,
        $cfg['user'],
        $cfg['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
}

try {
    $pdo = pdo_from_cfg($DB_ONLINE);
    $_SESSION['online'] = true;
} catch (Throwable $e) {
    $_SESSION['online'] = false;
    $pdo = pdo_from_cfg($DB_LOCAL);
}
