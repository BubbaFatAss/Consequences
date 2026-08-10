<?php
$cfg = require __DIR__ . '/config.php';

function db(): PDO {
    static $pdo = null;
    global $cfg;
    if ($pdo) return $pdo;
    $d = $cfg['db'];
    $dsn = "mysql:host={$d['host']};dbname={$d['dbname']};charset={$d['charset']}";
    $pdo = new PDO($dsn, $d['user'], $d['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function json($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
