<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Di Railway nilai ini datang dari variabel MYSQL*; lokal memakai default XAMPP.
$host = getenv('MYSQLHOST') ?: 'localhost';
$user = getenv('MYSQLUSER') ?: 'root';
$pass = getenv('MYSQLPASSWORD') !== false ? (string) getenv('MYSQLPASSWORD') : '';
$database = getenv('MYSQLDATABASE') ?: 'db_gst';
$port = (int) (getenv('MYSQLPORT') ?: 3306);

try {
    $koneksi = new mysqli($host, $user, $pass, $database, $port);
    $koneksi->set_charset('utf8mb4');

    // Database kosong (pertama kali deploy): impor db_gst.sql sekali saja.
    $ada = $koneksi->query("SHOW TABLES LIKE 'accounts'")->num_rows > 0;
    if (!$ada && is_file(__DIR__ . '/../db_gst.sql')) {
        $koneksi->multi_query((string) file_get_contents(__DIR__ . '/../db_gst.sql'));
        do {
            if ($hasil = $koneksi->store_result()) {
                $hasil->free();
            }
        } while ($koneksi->more_results() && $koneksi->next_result());
    }
} catch (mysqli_sql_exception $error) {
    error_log('Database connection failed: ' . $error->getMessage());
    throw new RuntimeException('Koneksi database gagal. Pastikan MySQL aktif dan database tersedia.');
}
