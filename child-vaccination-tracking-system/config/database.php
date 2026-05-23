<?php

declare(strict_types=1);

require_once __DIR__ . '/app.php';

$dbHost = '127.0.0.1';
$dbName = 'child_vaccination';
$dbUser = 'root';
$dbPass = '';
$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (PDOException $e) {
    if (PHP_SAPI === 'cli' || (isset($_GET['debug']) && $_GET['debug'] === '1')) {
        exit('Database connection failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
    }
    exit('Database connection failed. Please check config/database.php and ensure MySQL is running.');
}
