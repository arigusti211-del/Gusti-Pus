<?php
declare(strict_types=1);
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: ../dashboard.php');
    exit;
}

$errorMessage = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (strlen($name) < 3) {
        $errorMessage = 'Nama lengkap minimal 3 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Format email tidak valid.';
    } elseif (strlen($password) < 8) {
        $errorMessage = 'Password minimal 8 karakter.';
    } else {
        try {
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

            $cek = $koneksi->prepare('SELECT id FROM accounts WHERE email = ? LIMIT 1');
            $cek->bind_param('s', $email);
            $cek->execute();
            if ($cek->get_result()->fetch_assoc() !== null) {
                $errorMessage = 'Email tersebut sudah terdaftar.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $simpan = $koneksi->prepare("INSERT INTO accounts (name, email, password, role) VALUES (?, ?, ?, 'pengunjung')");
                $simpan->bind_param('sss', $name, $email, $hash);
                $simpan->execute();

                $_SESSION['user_id'] = (string) $koneksi->insert_id;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_identity'] = $email;
                $_SESSION['role'] = 'pengunjung';
                session_regenerate_id(true);
                header('Location: ../dashboard.php');
                exit;
            }
        } catch (Throwable $exception) {
            error_log('Registration error: ' . $exception->getMessage());
            $errorMessage = 'Pendaftaran belum dapat diproses. Silakan coba lagi.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar | Peduli Lindungi</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body class="auth-page">
    <main class="auth-card auth-card-wide">
        <section class="auth-visual">
            <a href="../gst.html" class="auth-brand auth-brand-light">Peduli Lindungi</a>
            <div class="auth-visual-content">
                <p class="eyebrow eyebrow-light">Akun Pengunjung</p>
                <h2>Bergabung untuk berbagi kebaikan</h2>
                <p>Daftar sekali untuk mengakses informasi publik dan berpartisipasi.</p>
            </div>
        </section>
        <section class="auth-form-panel">
            <p class="eyebrow">Pendaftaran</p>
            <h1>Buat akun</h1>
            <?php if ($errorMessage !== ''): ?><p class="alert" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <form method="post" action="register.php" class="auth-form">
                <label for="name">Nama lengkap</label>
                <input id="name" name="name" type="text" autocomplete="name" minlength="3" required value="<?= htmlspecialchars((string) ($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" autocomplete="email" required value="<?= htmlspecialchars((string) ($_POST['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                <button type="submit" class="button-link">Daftar</button>
            </form>
            <p class="secondary-link">Sudah punya akun? <a href="login.php">Masuk</a></p>
        </section>
    </main>
</body>
</html>
