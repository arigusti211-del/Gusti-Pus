<?php
declare(strict_types=1);

session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: ../dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../gst.html#login');
    exit;
}

$identity = trim((string) ($_POST['identity'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($identity === '' || $password === '') {
    header('Location: ../gst.html?error=1#login');
    exit;
}

try {
    require __DIR__ . '/../koneksi/koneksi.php';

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
        header('Location: ../gst.html?error=1#login');
        exit;
    }

    $storedPassword = (string) ($account[$passwordColumn] ?? '');
    $passwordIsHashed = password_get_info($storedPassword)['algo'] !== null;
    $passwordIsValid = $passwordIsHashed
        ? password_verify($password, $storedPassword)
        : ($storedPassword !== '' && hash_equals($storedPassword, $password));

    if (!$passwordIsValid) {
        header('Location: ../gst.html?error=1#login');
        exit;
    }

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
    $_SESSION['role'] = (
        strtolower((string) ($account['username'] ?? '')) === 'admin'
        || strtolower((string) ($account['email'] ?? '')) === 'admin@gem.com'
    ) ? 'admin' : 'pengunjung';
    header('Location: ../dashboard.php');
    exit;
} catch (Throwable $exception) {
    error_log('Login error: ' . $exception->getMessage());
    header('Location: ../gst.html?error=1#login');
    exit;
}
?>