<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = 'localhost';
$user = 'root';
$pass = '';
$database = 'db_gst';

try {
    $koneksi = new mysqli($host, $user, $pass, $database);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $error) {
    error_log('Database connection failed: ' . $error->getMessage());
    throw new RuntimeException('Koneksi database gagal. Pastikan MySQL aktif dan database db_gst tersedia.');
}