<?php
$host = getenv('DB_HOST') ?: 'mysql-anewar.alwaysdata.net';
$dbname = getenv('DB_NAME') ?: 'anewar_school_db';
$username = getenv('DB_USER') ?: 'anewar';
$password = getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

