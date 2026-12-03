<?php
require __DIR__ . '/config/koneksi.php';

$koneksi->query("DELETE FROM users WHERE email = 'admin@gem.com'");

echo "Akun demo lama dihapus.\n";
$result = $koneksi->query('SELECT id, name, email, role, created_at FROM accounts ORDER BY created_at DESC');
foreach ($result->fetch_all(MYSQLI_ASSOC) as $account) {
    echo $account['id'] . ' | ' . $account['name'] . ' | ' . $account['email'] . ' | ' . $account['role'] . ' | ' . $account['created_at'] . "\n";
}
