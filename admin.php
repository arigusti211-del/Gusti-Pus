<?php
declare(strict_types=1);
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini khusus pengelola/admin.');
}

require __DIR__ . '/config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $action = trim((string) ($_POST['action'] ?? ''));

    if ($id !== false && $id !== null && in_array($action, ['approved', 'rejected'], true)) {
        $statement = $koneksi->prepare('UPDATE donations SET status = ? WHERE id = ?');
        $statement->bind_param('si', $action, $id);
        $statement->execute();
    }

    header('Location: admin.php');
    exit;
}

$donations = $koneksi->query("SELECT id, nama, program, nominal, status, created_at
    FROM donations ORDER BY created_at DESC, id DESC")->fetch_all(MYSQLI_ASSOC);

$pending = count(array_filter($donations, fn(array $row): bool => $row['status'] === 'pending'));
$approved = array_filter($donations, fn(array $row): bool => $row['status'] === 'approved');
$rejected = count(array_filter($donations, fn(array $row): bool => $row['status'] === 'rejected'));
$approvedNominal = array_sum(array_map(fn(array $row): int => (int) $row['nominal'], $approved));

function rupiahAdmin(int $nominal): string {
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

function statusAdmin(string $status): array {
    return match ($status) {
        'approved' => ['Diterima', '#DDF3E4', '#14532D'],
        'rejected' => ['Ditolak', '#FDE2E2', '#991B1B'],
        default => ['Menunggu', '#FFF1D6', '#8A4B00'],
    };
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Periksa Pembayaran | Peduli Lindungi</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Inter, system-ui, sans-serif; background: #F7F5F2; color: #1F2328; }
        .layout { min-height: 100vh; display: flex; }
        aside { width: 240px; padding: 28px 16px; background: #8A4B00; color: white; }
        aside strong { display: block; font-size: 20px; }
        aside small { color: #E5E7EB; }
        nav { display: grid; gap: 6px; margin-top: 28px; }
        nav a { color: white; text-decoration: none; padding: 14px 16px; border-radius: 8px; }
        nav a.active { background: #C2560A; }
        main { flex: 1; min-width: 0; padding: 40px 32px; }
        .top { display: flex; justify-content: space-between; gap: 16px; }
        h1 { margin: 0; }
        .cards { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin: 28px 0; }
        .card { background: white; border: 1px solid #E5E1DA; border-radius: 12px; padding: 20px; }
        .card strong { display: block; font-size: 32px; margin-top: 6px; }
        .table-wrap { overflow-x: auto; background: white; border: 1px solid #E5E1DA; border-radius: 12px; }
        table { width: 100%; min-width: 760px; border-collapse: collapse; }
        th, td { padding: 14px 16px; border-bottom: 1px solid #EEEAE4; text-align: left; }
        th { color: #5B6168; font-size: 13px; }
        .status { display: inline-block; border-radius: 999px; padding: 5px 10px; font-size: 13px; font-weight: 700; }
        .actions { display: flex; gap: 8px; }
        button { border: 0; border-radius: 8px; padding: 10px 14px; cursor: pointer; font-weight: 700; }
        .approve { background: #14532D; color: white; }
        .reject { background: white; color: #991B1B; border: 1px solid #991B1B; }
        @media (max-width: 760px) { .layout { display: block; } aside { width: 100%; } .cards { grid-template-columns: 1fr; } main { padding: 24px 16px; } }
    </style>
</head>
<body>
<div class="layout">
    <aside>
        <strong>Peduli Lindungi</strong>
        <small>Panel Admin</small>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a class="active" href="admin.php">Pembayaran</a>
            <a href="dashboard.php#donasi">Program</a>
            <a href="admin.php#daftar">Donatur</a>
        </nav>
    </aside>

    <main>
        <div class="top">
            <div>
                <h1>Periksa Pembayaran</h1>
                <p>Terima atau tolak donasi yang masuk.</p>
            </div>
            <a href="dashboard.php">Kembali ke Dashboard</a>
        </div>

        <div class="cards">
            <div class="card">Menunggu pemeriksaan<strong><?= $pending ?></strong></div>
            <div class="card">Diterima<strong><?= count($approved) ?></strong><span><?= rupiahAdmin($approvedNominal) ?></span></div>
            <div class="card">Ditolak<strong><?= $rejected ?></strong></div>
        </div>

        <div class="table-wrap">
            <table id="daftar">
                <thead><tr><th>Waktu</th><th>Nama</th><th>Program</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($donations as $donation): ?>
                    <?php [$statusText, $statusBg, $statusColor] = statusAdmin((string) $donation['status']); ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $donation['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $donation['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $donation['program'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= rupiahAdmin((int) $donation['nominal']) ?></td>
                        <td><span class="status" style="background:<?= $statusBg ?>;color:<?= $statusColor ?>"><?= $statusText ?></span></td>
                        <td>
                            <?php if ($donation['status'] === 'pending'): ?>
                                <form method="post" class="actions">
                                    <input type="hidden" name="id" value="<?= (int) $donation['id'] ?>">
                                    <button class="approve" type="submit" name="action" value="approved">Terima</button>
                                    <button class="reject" type="submit" name="action" value="rejected">Tolak</button>
                                </form>
                            <?php else: ?>
                                Sudah diperiksa
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>
