<?php
declare(strict_types=1);

session_start();

require __DIR__ . '/config/koneksi.php';

$koneksi->query("CREATE TABLE IF NOT EXISTS donations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(191) NOT NULL,
    program VARCHAR(191) NOT NULL,
    nominal INT UNSIGNED NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$koneksi->query("ALTER TABLE donations MODIFY COLUMN status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending'");

$situs = [
    'nama' => 'Peduli Lindungi',
    'slogan' => 'Bersama kita peduli, bersama kita lindungi.',
    'judul' => 'Berbagi Sedikit, Berarti Besar Bagi Mereka',
    'subjudul' => 'Salurkan donasi untuk membantu mahasiswa kurang mampu, mendukung kesehatan, dan membantu korban bencana.',
    'foto_hero' => 'assets/images/Logo Oranye PeduliLindungi Minimalis.png',
    'email' => 'arigusti211@gmail.com',
    'wa' => '085221209870',
];

$tentang = [
    'teks' => 'Peduli Lindungi menghubungkan donatur dengan dukungan kebutuhan pokok bagi mahasiswa kurang mampu, layanan kesehatan dasar, dan bantuan untuk warga terdampak bencana. Progres donasi tiap program dapat dipantau secara terbuka.',
    'foto' => 'assets/images/foto tentang kami.jpg',
    'poin' => [
        'Bantuan kebutuhan pokok untuk mahasiswa, layanan kesehatan, dan tanggap bencana',
        'Progres pengumpulan dana tiap program bisa dilihat',
        'Nominal bebas, mulai dari Rp 1.000',
    ],
];

$program = [
    ['nama' => 'Mahasiswa Kurang Mampu', 'deskripsi' => 'Menyalurkan sembako dan kebutuhan pokok bagi mahasiswa dari keluarga kurang mampu.', 'target' => 0, 'foto' => 'assets/images/mahasiswa kurang mampu.jpg'],
    ['nama' => 'Sehat Bersama', 'deskripsi' => 'Membantu biaya berobat dan kebutuhan kesehatan dasar bagi warga yang membutuhkan.', 'target' => 0, 'foto' => 'assets/images/sehat bersama.jpg'],
    ['nama' => 'Siaga Bencana', 'deskripsi' => 'Menyalurkan makanan, air bersih, dan perlengkapan darurat bagi korban bencana alam.', 'target' => 0, 'foto' => 'assets/images/siaga bencana.jpg'],
];

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function isi($v, $placeholder) { return $v !== '' ? e($v) : '<span class="kosong">[' . e($placeholder) . ']</span>'; }
function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function nama_program($p, $i) { return $p['nama'] !== '' ? $p['nama'] : 'Program ' . ($i + 1); }

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim((string)($_POST['nama'] ?? ''));
    $pilih = trim((string)($_POST['program'] ?? ''));
    $nominalInput = preg_replace('/\D+/', '', (string)($_POST['nominal'] ?? ''));
    $nominal = (int)$nominalInput;
    $programValid = false;
    foreach ($program as $item) {
        if ($item['nama'] === $pilih) {
            $programValid = true;
            break;
        }
    }

    if ($nama === '' || $nominal < 1000 || $nominal > 4294967295 || !$programValid) {
        $pesan = 'Isi nama, pilih program, dan nominal minimal Rp 1.000.';
    } else {
        $statement = $koneksi->prepare('INSERT INTO donations (nama, program, nominal, status) VALUES (?, ?, ?, ?)');
        $pendingStatus = 'pending';
        $statement->bind_param('ssis', $nama, $pilih, $nominal, $pendingStatus);
        $statement->execute();
        $pesan = 'Terima kasih, ' . $nama . '! Donasi ' . rupiah($nominal) . ' untuk ' . $pilih . ' sudah tersimpan.';
    }
}

foreach ($program as $i => $p) {
    $statement = $koneksi->prepare("SELECT COALESCE(SUM(nominal), 0) AS total FROM donations WHERE program = ? AND status = 'approved'");
    $statement->bind_param('s', $p['nama']);
    $statement->execute();
    $program[$i]['terkumpul'] = (int)$statement->get_result()->fetch_assoc()['total'];
}

$countDonatur = (int)$koneksi->query('SELECT COUNT(DISTINCT nama) AS total FROM donations WHERE status = "approved"')->fetch_assoc()['total'];
$countPenerima = (int)$koneksi->query('SELECT COUNT(*) AS total FROM donations WHERE status = "approved"')->fetch_assoc()['total'];
$donasiTerbaru = $koneksi->query('SELECT nama, program, nominal, created_at FROM donations WHERE status = "approved" ORDER BY created_at DESC, id DESC LIMIT 10')->fetch_all(MYSQLI_ASSOC);
$pendingDonationCount = (int)$koneksi->query("SELECT COUNT(*) AS total FROM donations WHERE status = 'pending'")->fetch_assoc()['total'];

$statistik = [
    ['angka' => $countDonatur, 'label' => 'Donatur'],
    ['angka' => count($program), 'label' => 'Program Aktif'],
    ['angka' => $countPenerima, 'label' => 'Donasi Masuk'],
    ['angka' => 0, 'label' => 'Relawan'],
];

$galeri = [
  ['src' => 'assets/images/galeri1.jpg', 'alt' => 'Ilustrasi bantuan donasi untuk masyarakat'],
  ['src' => 'assets/images/galeri2.jpg', 'alt' => 'Ilustrasi permukiman terdampak banjir'],
  ['src' => 'assets/images/galeri3.jpg', 'alt' => 'Relawan menyiapkan bantuan kebutuhan pokok'],
  ['src' => 'assets/images/galeri4.jpg', 'alt' => 'Ilustrasi ajakan berdonasi bersama'],
];
$userName = (string)($_SESSION['user_name'] ?? $_SESSION['user_identity'] ?? 'Pengunjung');
$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin = $isLoggedIn && ($_SESSION['role'] ?? '') === 'admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($situs['nama']) ?></title>
  <link rel="stylesheet" href="assets/css/dashboard.css?v=20261201-donasi1">
</head>
<body>
  <header class="navbar">
    <div class="container nav-inner">
      <a href="#beranda" class="logo"><?= e($situs['nama']) ?></a>
      <button class="menu-btn" id="menuBtn" aria-label="Menu">&#9776;</button>
      <nav id="navMenu" class="nav-menu">
        <a href="#beranda">Beranda</a>
        <a href="#tentang">Tentang</a>
        <a href="#program">Program</a>
        <a href="#galeri">Galeri</a>
        <a href="#donasi" class="btn btn-small">Donasi</a>
        <?php if ($isLoggedIn): ?>
          <?php if ($isAdmin): ?><a href="admin.php" class="btn btn-small">Periksa <?= $pendingDonationCount ?> Donasi Masuk</a><?php endif; ?>
          <form method="post" action="auth/logout.php"><button type="submit" class="logout-button">Keluar (<?= e($userName) ?>)</button></form>
        <?php else: ?>
          <a href="auth/register.php">Daftar</a>
          <a href="auth/login.php" class="logout-button">Masuk</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <section class="section ajakan" aria-label="Cara ikut membantu">
    <div class="container action-grid">
      <article class="action-item">
        <span class="action-icon" aria-hidden="true"><img src="assets/images/donatur.svg" alt=""></span>
        <div class="action-copy"><h3>DONATUR</h3><p>Bantu kebutuhan pokok mahasiswa, layanan kesehatan, dan warga terdampak bencana.</p><a class="action-link" href="#donasi">AYO BERDONASI <span aria-hidden="true">&rarr;</span></a></div>
      </article>
      <article class="action-item">
        <span class="action-icon" aria-hidden="true"><img src="assets/images/galang-dana.svg" alt=""></span>
        <div class="action-copy"><h3>GALANG DANA</h3><p>Dukung kebutuhan pokok mahasiswa, layanan kesehatan dasar, serta bantuan bagi warga terdampak bencana.</p><a class="action-link" href="#program">LIHAT PROGRAM <span aria-hidden="true">&rarr;</span></a></div>
      </article>
      <article class="action-item">
        <span class="action-icon" aria-hidden="true"><img src="assets/images/fundraiser.svg" alt=""></span>
        <div class="action-copy"><h3>FUNDRAISER</h3><p>Ajak lebih banyak orang mendukung pendidikan, kesehatan, dan bantuan bencana bersama Peduli Lindungi.</p><button class="action-link action-share" type="button" data-share-dashboard>JADI FUNDRAISER <span aria-hidden="true">&rarr;</span></button><p class="share-status" aria-live="polite"></p></div>
      </article>
    </div>
  </section>

  <section id="beranda" class="hero">
    <div class="container hero-inner">
      <div class="hero-text">
        <h1><?= isi($situs['judul'], 'Judul utama website') ?></h1>
        <p><?= isi($situs['subjudul'], 'Kalimat pendukung') ?></p>
        <a href="#donasi" class="btn">Mulai Berdonasi</a>
        <a href="#program" class="btn btn-outline">Lihat Program</a>
      </div>
      <?php if ($situs['foto_hero'] !== ''): ?><img src="<?= e($situs['foto_hero']) ?>" alt="Hero"><?php else: ?><div class="ph ph-hero">Foto Hero</div><?php endif; ?>
    </div>
  </section>

  <section class="stats"><div class="container stats-grid">
    <?php foreach ($statistik as $s): ?><div><b class="count" data-target="<?= (int)$s['angka'] ?>">0</b><span><?= isi($s['label'], 'Keterangan') ?></span></div><?php endforeach; ?>
  </div></section>

  <section id="tentang" class="section"><div class="container about">
    <?php if ($tentang['foto'] !== ''): ?><img src="<?= e($tentang['foto']) ?>" alt="Tentang kami"><?php else: ?><div class="ph ph-about">Foto Tentang Kami</div><?php endif; ?>
    <div><h2>Tentang Kami</h2><p><?= isi($tentang['teks'], 'Isi penjelasan tentang organisasi') ?></p>
      <ul class="check"><?php foreach ($tentang['poin'] as $poin): ?><li><?= isi($poin, 'Poin') ?></li><?php endforeach; ?></ul>
    </div>
  </div></section>

  <section id="program" class="section bg-light"><div class="container">
    <h2 class="center">Program</h2><div class="cards">
      <?php foreach ($program as $i => $p): $persen = $p['target'] > 0 ? min(100, (int)round($p['terkumpul'] / $p['target'] * 100)) : 0; ?>
        <article class="card">
          <?php if ($p['foto'] !== ''): ?><img src="<?= e($p['foto']) ?>" alt="<?= e(nama_program($p, $i)) ?>"><?php else: ?><div class="ph ph-card">Foto Program <?= $i + 1 ?></div><?php endif; ?>
          <div class="card-body"><h3><?= e(nama_program($p, $i)) ?></h3><p><?= e($p['deskripsi']) ?></p>
            <div class="progress"><div class="bar" style="width:<?= $persen ?>%" data-percent="<?= $persen ?>"></div></div>
            <small>Terkumpul <?= rupiah($p['terkumpul']) ?> dari <?= rupiah($p['target']) ?></small>
            <a href="#donasi" class="btn btn-block" data-program="<?= e(nama_program($p, $i)) ?>">Bantu Sekarang</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div></section>

  <section id="galeri" class="section"><div class="container"><h2 class="center">Galeri</h2><div class="gallery">
    <?php foreach ($galeri as $foto): ?><img src="<?= e($foto['src']) ?>" alt="<?= e($foto['alt']) ?>" loading="lazy"><?php endforeach; ?>
  </div></div></section>

  <section id="donasi" class="section bg-light"><div class="container form-wrap"><h2 class="center">Form Donasi</h2>
    <form method="post" action="#donasi">
      <label for="nama">Nama<input type="text" id="nama" name="nama" required placeholder="Nama lengkap"></label>
      <label for="programSelect">Program<select id="programSelect" name="program"><?php foreach ($program as $i => $p): ?><option><?= e(nama_program($p, $i)) ?></option><?php endforeach; ?></select></label>
      <label for="nominal">Nominal (Rp)<input type="text" id="nominal" name="nominal" inputmode="numeric" autocomplete="off" maxlength="13" required placeholder="Contoh: 100.000" oninput="const angka = this.value.replace(/\D/g, '').slice(0, 10); this.value = angka.replace(/\B(?=(\d{3})+(?!\d))/g, '.')"></label>
      <button type="submit" class="btn btn-block">Kirim</button>
      <?php if ($pesan !== ''): ?><p class="pesan"><?= e($pesan) ?></p><?php endif; ?>
    </form>
    <div class="donation-history">
      <h3>Donasi Terbaru</h3>
      <?php if ($donasiTerbaru === []): ?>
        <p class="history-empty">Belum ada donasi yang masuk.</p>
      <?php else: ?>
        <div class="history-table-wrap">
          <table class="history-table">
            <thead><tr><th>Donatur</th><th>Program</th><th>Nominal</th><th>Waktu</th></tr></thead>
            <tbody>
              <?php foreach ($donasiTerbaru as $donasi): ?>
                <tr>
                  <td><?= e($donasi['nama']) ?></td>
                  <td><?= e($donasi['program']) ?></td>
                  <td class="history-amount"><?= rupiah($donasi['nominal']) ?></td>
                  <td><?= e(date('d/m/Y H:i', strtotime($donasi['created_at']))) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div></section>

  <dialog class="photo-viewer" id="photoViewer" aria-labelledby="photoViewerCaption">
    <div class="photo-viewer-content">
      <button class="photo-viewer-close" type="button" data-close-photo>Tutup</button>
      <img id="photoViewerImage" src="" alt="">
      <p id="photoViewerCaption"></p>
    </div>
  </dialog>
  <footer class="footer"><div class="container footer-inner"><div><a href="#beranda" class="logo"><?= e($situs['nama']) ?></a><p><?= isi($situs['slogan'], 'Slogan singkat') ?></p></div><div><h4>Kontak</h4><p>Email: <?= isi($situs['email'], 'isi email') ?></p><p>WhatsApp: <?= isi($situs['wa'], 'isi nomor') ?></p></div></div><p class="copy">&copy; <?= date('Y') ?> <?= e($situs['nama']) ?>.</p></footer>
  <script src="assets/js/script.js?v=20261201-donasi1"></script>
</body>
</html>