<?php
define('DB_HOST', getenv('DB_HOST') ?: 'mysql-anewar.alwaysdata.net');
define('DB_NAME', getenv('DB_NAME') ?: 'anewar_school_db');
define('DB_USER', getenv('DB_USER') ?: 'anewar');
define('DB_PASS', getenv('DB_PASS') ?: '');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
