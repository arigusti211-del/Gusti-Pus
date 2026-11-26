<?php
declare(strict_types=1);

session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim((string) ($_POST['identity'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($identity === '' || $password === '') {
        $errorMessage = 'Email/nama pengguna dan password wajib diisi.';
    } else {
        try {
            require __DIR__ . '/koneksi/koneksi.php';

            $tableName = null;
            $identityColumn = null;
            $passwordColumn = null;
            $identityNames = ['email', 'email_user', 'user_email', 'username', 'user_name', 'nama_user', 'nama', 'user'];
            $passwordNames = ['password', 'pass', 'kata_sandi', 'sandi'];

            foreach (['users', 'login'] as $candidateTable) {
                $safeTable = '`' . str_replace('`', '``', $candidateTable) . '`';
                try {
                    $result = $koneksi->query("SHOW COLUMNS FROM {$safeTable}");
                } catch (mysqli_sql_exception $error) {
                    continue;
                }

                $candidateColumns = [];
                while ($column = $result->fetch_assoc()) {
                    $candidateColumns[strtolower($column['Field'])] = $column['Field'];
                }

                foreach ($identityNames as $name) {
                    if (isset($candidateColumns[$name])) {
                        $identityColumn = $candidateColumns[$name];
                        break;
                    }
                }
                foreach ($passwordNames as $name) {
                    if (isset($candidateColumns[$name])) {
                        $passwordColumn = $candidateColumns[$name];
                        break;
                    }
                }

                if ($identityColumn !== null && $passwordColumn !== null) {
                    $tableName = $candidateTable;
                    break;
                }

                $identityColumn = null;
                $passwordColumn = null;
            }

            if ($tableName === null || $identityColumn === null || $passwordColumn === null) {
                throw new RuntimeException('Tabel users/login belum memiliki kolom nama pengguna dan password yang dikenali.');
            }

            $safeTable = '`' . str_replace('`', '``', $tableName) . '`';
            $safeIdentity = '`' . str_replace('`', '``', $identityColumn) . '`';
            $statement = $koneksi->prepare("SELECT * FROM {$safeTable} WHERE {$safeIdentity} = ? LIMIT 1");
            $statement->bind_param('s', $identity);
            $statement->execute();
            $account = $statement->get_result()->fetch_assoc();

            if ($account === null) {
                $errorMessage = 'Email/nama pengguna atau password salah.';
            } else {
                $storedPassword = (string) ($account[$passwordColumn] ?? '');
                $passwordIsHashed = password_get_info($storedPassword)['algo'] !== null;
                $passwordIsValid = $passwordIsHashed
                    ? password_verify($password, $storedPassword)
                    : ($storedPassword !== '' && hash_equals($storedPassword, $password));

                if (!$passwordIsValid) {
                    $errorMessage = 'Email/nama pengguna atau password salah.';
                } else {
                    if (!$passwordIsHashed) {
                        $safePassword = '`' . str_replace('`', '``', $passwordColumn) . '`';
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $update = $koneksi->prepare("UPDATE {$safeTable} SET {$safePassword} = ? WHERE {$safeIdentity} = ?");
                        $update->bind_param('ss', $newHash, $identity);
                        $update->execute();
                    }

                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (string) ($account['id'] ?? $account['id_user'] ?? $account['user_id'] ?? $identity);
                    $_SESSION['user_name'] = (string) ($account['nama'] ?? $account['name'] ?? $account['username'] ?? $account['email'] ?? $identity);
                    $_SESSION['user_identity'] = $identity;
                    header('Location: dashboard.php');
                    exit;
                }
            }
        } catch (Throwable $exception) {
            error_log('Login error: ' . $exception->getMessage());
            $errorMessage = 'Login belum dapat diproses. Pastikan database dan tabel akun tersedia.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | Gusti</title>
    <link rel="stylesheet" href="gst.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body class="auth-page">
    <main class="auth-card auth-card-wide">
        <section class="auth-visual" aria-label="Informasi akun">
            <a href="gst.html" class="auth-brand auth-brand-light">Gusti</a>
            <div class="auth-visual-content">
                <p class="eyebrow eyebrow-light">Akses aman</p>
                <h2>Selamat datang kembali</h2>
                <p>Masuk untuk mengelola akun dan melihat dashboard Anda.</p>
            </div>
        </section>

        <section class="auth-form-panel">
            <a href="gst.html" class="auth-brand auth-brand-mobile">Gusti</a>
            <p class="eyebrow">Area pengguna</p>
            <h1>Masuk ke akun</h1>
            <p class="muted">Gunakan akun yang tersimpan di database.</p>
            <?php if ($errorMessage !== ''): ?>
                <p class="alert" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <form method="post" action="login.php" class="auth-form">
                <label for="identity">Email atau nama pengguna</label>
                <input id="identity" name="identity" type="text" autocomplete="username" required value="<?= htmlspecialchars((string) ($_POST['identity'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <button type="submit" class="button-link">Masuk</button>
            </form>
            <a class="secondary-link" href="cek_koneksi.php">Cek koneksi database</a>
        </section>
    </main>
</body>
</html>