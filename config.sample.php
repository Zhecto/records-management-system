<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'records_db');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');            // XAMPP default; change on a real server
define('STORAGE_PATH', 'C:/xampp/records_storage');
define('MAX_UPLOAD_BYTES', 10 * 1024 * 1024);   // limit files to 10 MB

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS, $options
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('Database connection failed.');
}