<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header('Location: gst.html');
    exit;
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard</title>
    <link rel="stylesheet" href="gst.css">
</head>
<body class="dashboard-demo">
    <main class="demo-card">
        <p class="demo-label">Login berhasil</p>
        <h1>Selamat datang, Admin</h1>
        <p>Email: <?= htmlspecialchars($_SESSION['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
        <form method="post" action="logout.php">
            <button type="submit">Keluar</button>
        </form>
    </main>
</body>
</html>