<?php
declare(strict_types=1);
session_start();

require __DIR__ . '/../config/koneksi.php';

$koneksi->query("CREATE TABLE IF NOT EXISTS accounts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(191) NOT NULL,
    email VARCHAR(191) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'pengunjung',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$admin = $koneksi->query("SELECT id FROM accounts WHERE role = 'admin' LIMIT 1")->fetch_assoc();
if ($admin !== null) {
    exit('Akun admin sudah tersedia. Gunakan halaman login untuk masuk.');
}

$errorMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $errorMessage = 'Lengkapi nama, email valid, dan password minimal 8 karakter.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $simpan = $koneksi->prepare("INSERT INTO accounts (name, email, password, role) VALUES (?, ?, ?, 'admin')");
        $simpan->bind_param('sss', $name, $email, $hash);
        $simpan->execute();

        $_SESSION['user_id'] = (string) $koneksi->insert_id;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_identity'] = $email;
        $_SESSION['role'] = 'admin';
        session_regenerate_id(true);
        header('Location: ../admin.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengaturan Admin</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body class="auth-page">
    <main class="auth-card">
        <p class="eyebrow">Pengaturan awal</p>
        <h1>Buat akun admin</h1>
        <p class="muted">Hanya dapat digunakan sebelum akun admin dibuat.</p>
        <?php if ($errorMessage !== ''): ?><p class="alert" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <form method="post" class="auth-form">
            <label for="name">Nama admin</label>
            <input id="name" name="name" type="text" required minlength="3">
            <label for="email">Email admin</label>
            <input id="email" name="email" type="email" required>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required minlength="8">
            <button type="submit" class="button-link">Buat Admin</button>
        </form>
    </main>
</body>
</html>
