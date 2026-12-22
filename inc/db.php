<?php
$configFile = __DIR__ . '/../config.php';
if (!file_exists($configFile)) {
    die('Missing config.php — copy config.example.php to config.php and fill in your database details. See README.md.');
}
$CONFIG = require $configFile;
try {
    $pdo = new PDO(
        'mysql:host=' . $CONFIG['db_host'] . ';dbname=' . $CONFIG['db_name'] . ';charset=utf8mb4',
        $CONFIG['db_user'],
        $CONFIG['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
} catch (PDOException $e) {
    die('Database connection failed. Check config.php credentials.');
}
