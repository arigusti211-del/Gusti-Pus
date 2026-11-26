<?php
declare(strict_types=1);

try {
    require __DIR__ . '/koneksi/koneksi.php';
    $koneksi->query('SELECT 1');
    $database = $koneksi->query('SELECT DATABASE()')->fetch_row()[0] ?? 'tidak diketahui';
    $status = 'terhubung';
    $pesan = 'Koneksi MySQL berhasil.';
} catch (Throwable $error) {
    http_response_code(503);
    $status = 'gagal';
    $pesan = $error->getMessage();
    $database = 'db_gst';
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cek Koneksi Database</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body class="utility-page">
    <main class="utility-card">
        <p class="eyebrow">Status sistem</p>
        <h1>Cek koneksi database</h1>
        <p class="status-pill status-<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars(strtoupper($status), ENT_QUOTES, 'UTF-8') ?>
        </p>
        <p><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?></p>
        <p class="muted">Database: <?= htmlspecialchars($database, ENT_QUOTES, 'UTF-8') ?></p>
        <a class="button-link" href="login.php">Kembali ke login</a>
    </main>
</body>
</html>