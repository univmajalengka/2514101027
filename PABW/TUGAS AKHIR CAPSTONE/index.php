<?php
declare(strict_types=1);

session_start();
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/db.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah(int $amount): string
{
    return 'Rp' . number_format($amount, 0, ',', '.');
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pdo = null;
$databaseError = null;
try {
    $pdo = database();
} catch (Throwable $error) {
    $databaseError = 'Database belum tersambung. Periksa konfigurasi database dan pastikan tabel sudah diimport.';
}

$packages = [];
$orders = [];
$formErrors = [];
$openBookingDialog = false;
$formValues = [
    'id' => '',
    'paket_id' => '',
    'nama_pemesan' => '',
    'nomor_hp' => '',
    'tanggal_pesan' => date('Y-m-d'),
    'jumlah_peserta' => '1',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $formErrors[] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
        $openBookingDialog = $action === 'save';
    } elseif (!$pdo) {
        $formErrors[] = $databaseError ?? 'Database belum tersedia.';
        $openBookingDialog = $action === 'save';
    } elseif ($action === 'delete') {
        $orderId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($orderId && $orderId > 0) {
            $statement = $pdo->prepare('DELETE FROM pemesanan WHERE id = :id');
            $statement->execute(['id' => $orderId]);
            header('Location: index.php?status=deleted#pemesanan');
            exit;
        }
        $formErrors[] = 'Pesanan yang dipilih tidak valid.';
    } elseif ($action === 'save') {
        $openBookingDialog = true;
        $formValues = [
            'id' => is_string($_POST['id'] ?? null) ? $_POST['id'] : '',
            'paket_id' => is_string($_POST['paket_id'] ?? null) ? $_POST['paket_id'] : '',
            'nama_pemesan' => trim(is_string($_POST['nama_pemesan'] ?? null) ? $_POST['nama_pemesan'] : ''),
            'nomor_hp' => trim(is_string($_POST['nomor_hp'] ?? null) ? $_POST['nomor_hp'] : ''),
            'tanggal_pesan' => is_string($_POST['tanggal_pesan'] ?? null) ? $_POST['tanggal_pesan'] : '',
            'jumlah_peserta' => is_string($_POST['jumlah_peserta'] ?? null) ? $_POST['jumlah_peserta'] : '',
        ];

        $packageId = filter_var($formValues['paket_id'], FILTER_VALIDATE_INT);
        $orderId = $formValues['id'] === '' ? null : filter_var($formValues['id'], FILTER_VALIDATE_INT);
        $participants = filter_var($formValues['jumlah_peserta'], FILTER_VALIDATE_INT);
        $bookingDate = DateTimeImmutable::createFromFormat('!Y-m-d', $formValues['tanggal_pesan']);
        $dateIsValid = $bookingDate && $bookingDate->format('Y-m-d') === $formValues['tanggal_pesan'];
        $selectedPackage = null;

        if (preg_match('/^.{1,120}$/u', $formValues['nama_pemesan']) !== 1) {
            $formErrors[] = 'Nama pemesan wajib diisi (maksimal 120 karakter).';
        }
        if (!preg_match('/^[0-9+()\-\s]{8,25}$/', $formValues['nomor_hp'])) {
            $formErrors[] = 'Nomor HP wajib diisi dengan nomor yang valid.';
        }
        if (!$dateIsValid || $bookingDate < new DateTimeImmutable('today')) {
            $formErrors[] = 'Tanggal kunjungan wajib diisi dan tidak boleh sebelum hari ini.';
        }
        if (!$participants || $participants < 1 || $participants > 500) {
            $formErrors[] = 'Jumlah peserta harus antara 1 sampai 500 orang.';
        }
        if (!$packageId) {
            $formErrors[] = 'Pilih sesi tiket PICTNIQ terlebih dahulu.';
        } else {
            $packageCheck = $pdo->prepare(
            "SELECT id, nama, harga_mulai, satuan_harga FROM paket_wisata
                 WHERE id = :id AND aktif = 1 AND satuan_harga IN ('per orang', 'per paket')"
            );
            $packageCheck->execute(['id' => $packageId]);
            $selectedPackage = $packageCheck->fetch();
            if (!$selectedPackage) {
                $formErrors[] = 'Sesi tiket yang dipilih tidak tersedia.';
            } elseif ($dateIsValid) {
                $dayNumber = (int) $bookingDate->format('N');
                $isWeekdayPackage = stripos($selectedPackage['nama'], 'weekday') !== false;
                $isWeekendPackage = stripos($selectedPackage['nama'], 'weekend') !== false;
                if (($isWeekdayPackage && $dayNumber > 4) || ($isWeekendPackage && $dayNumber < 5)) {
                    $formErrors[] = 'Sesi tiket tidak sesuai dengan hari kunjungan. Weekday berlaku Senin–Kamis, weekend berlaku Jumat–Minggu.';
                }
            }
        }
        if ($formValues['id'] !== '' && (!$orderId || $orderId < 1)) {
            $formErrors[] = 'ID pesanan tidak valid.';
        } elseif ($orderId && $orderId > 0) {
            $existingOrder = $pdo->prepare('SELECT id FROM pemesanan WHERE id = :id');
            $existingOrder->execute(['id' => $orderId]);
            if (!$existingOrder->fetch()) {
                $formErrors[] = 'Pesanan yang akan diubah sudah tidak tersedia.';
            }
        }

        if (!$formErrors) {
            $ticketPrice = (int) $selectedPackage['harga_mulai'];
            $total = $ticketPrice * $participants;
            $values = [
                'paket_id' => $packageId,
                'nama_pemesan' => $formValues['nama_pemesan'],
                'nomor_hp' => $formValues['nomor_hp'],
                'tanggal_pesan' => $formValues['tanggal_pesan'],
                'durasi_hari' => 1,
                'jumlah_peserta' => $participants,
                'layanan_json' => '[]',
                'harga_paket' => $ticketPrice,
                'total_tagihan' => $total,
            ];

            if ($orderId) {
                $values['id'] = $orderId;
                $statement = $pdo->prepare(
                    'UPDATE pemesanan SET paket_id = :paket_id, nama_pemesan = :nama_pemesan,
                     nomor_hp = :nomor_hp, tanggal_pesan = :tanggal_pesan, durasi_hari = :durasi_hari,
                     jumlah_peserta = :jumlah_peserta, layanan_json = :layanan_json,
                     harga_paket = :harga_paket, total_tagihan = :total_tagihan WHERE id = :id'
                );
                $statement->execute($values);
                header('Location: index.php?status=updated#pemesanan');
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO pemesanan
                     (paket_id, nama_pemesan, nomor_hp, tanggal_pesan, durasi_hari,
                      jumlah_peserta, layanan_json, harga_paket, total_tagihan)
                     VALUES (:paket_id, :nama_pemesan, :nomor_hp, :tanggal_pesan, :durasi_hari,
                      :jumlah_peserta, :layanan_json, :harga_paket, :total_tagihan)'
                );
                $statement->execute($values);
                header('Location: index.php?status=created#pemesanan');
            }
            exit;
        }
    }
}

if ($pdo) {
    try {
        $packages = $pdo->query(
            'SELECT id, nama, deskripsi, gambar_url, video_url, harga_mulai, satuan_harga
             FROM paket_wisata WHERE aktif = 1 ORDER BY urutan, id'
        )->fetchAll();
        $orders = $pdo->query(
            'SELECT p.*, w.nama AS nama_paket, w.satuan_harga AS satuan_harga
             FROM pemesanan p INNER JOIN paket_wisata w ON w.id = p.paket_id
             ORDER BY p.dibuat_pada DESC, p.id DESC'
        )->fetchAll();
    } catch (Throwable $error) {
        $databaseError = 'Data belum bisa dibaca. Pastikan struktur database sudah diimport.';
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
        $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
        if ($editId) {
            $statement = $pdo->prepare('SELECT * FROM pemesanan WHERE id = :id');
            $statement->execute(['id' => $editId]);
            $orderToEdit = $statement->fetch();
            if ($orderToEdit) {
                $formValues = [
                    'id' => (string) $orderToEdit['id'],
                    'paket_id' => (string) $orderToEdit['paket_id'],
                    'nama_pemesan' => (string) $orderToEdit['nama_pemesan'],
                    'nomor_hp' => (string) $orderToEdit['nomor_hp'],
                    'tanggal_pesan' => (string) $orderToEdit['tanggal_pesan'],
                    'jumlah_peserta' => (string) $orderToEdit['jumlah_peserta'],
                ];
                $openBookingDialog = true;
            }
        }
    }
}

$bookablePackages = [];
foreach ($packages as $package) {
    if (in_array($package['satuan_harga'], ['per orang', 'per paket'], true)) {
        $bookablePackages[] = $package;
    }
}

$statusMessages = [
    'created' => 'Pesanan berhasil disimpan.',
    'updated' => 'Pesanan berhasil diperbarui.',
    'deleted' => 'Pesanan berhasil dihapus.',
];
$statusKey = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$statusMessage = $statusMessages[$statusKey] ?? '';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f8f6ef">
  <meta name="description" content="Pilihan tiket masuk dan paket foto di PICTNIQ Land Jogja.">
  <title>PICTNIQ Jogja — Wisata Gunungkidul</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css?v=3">
  <script src="script.js" defer></script>
</head>
<body>
  <header class="site-header">
    <a class="brand" href="#beranda" aria-label="PICTNIQ Jogja, ke beranda">
      <span class="brand-mark" aria-hidden="true">P</span>
      <span>pictniq<span class="brand-dot">.</span></span>
    </a>

    <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="main-menu">
      <span></span><span></span><span></span>
    </button>

    <nav class="main-menu" id="main-menu" aria-label="Menu utama">
      <a class="nav-link active" href="#beranda">Beranda</a>
      <a class="nav-link" href="#galeri">Dokumentasi Kegiatan</a>
      <a class="nav-link" href="#video">Video</a>
      <a class="nav-link" href="#paket">Paket PICTNIQ</a>
      <a class="nav-link" href="#pemesanan">Daftar pesanan</a>
      <a class="mobile-location-link" href="https://maps.google.com/?q=PICTNIQ+Land+Gunungkidul" target="_blank" rel="noreferrer">Lihat lokasi ↗</a>
    </nav>
    <a class="header-cta" href="https://maps.google.com/?q=PICTNIQ+Land+Gunungkidul" target="_blank" rel="noreferrer">Lihat lokasi <span aria-hidden="true">↗</span></a>
  </header>

  <main>
    <section class="hero section-wrap" id="beranda">
      <div class="hero-copy">
        <div class="eyebrow"><span class="eyebrow-line"></span> WISATA · GUNUNGKIDUL</div>
        <h1>Keliling dunia,<br><em>di Jogja.</em></h1>
        <p class="hero-description">Jelajahi landmark dunia, nikmati panorama bukit, kuliner, dan wahana keluarga di satu tempat.</p>
        <div class="hero-actions">
          <a class="button button-dark" href="#paket">Lihat tiket <span aria-hidden="true">↘</span></a>
          <a class="button button-outline" href="#galeri">Lihat dokumentasi <span aria-hidden="true">↘</span></a>
        </div>
      </div>
      <div class="hero-visual">
        <div class="hero-photo photo-frame">
          <img src="https://image.idn.media/post/20250405/1000364038-759160577ba6e08b02b9cea2a6d29d8f-83799b19b6f41215950aef629cd731b0.jpg" alt="Gerbang bergaya klasik di PICTNIQ Gunungkidul" fetchpriority="high">
          <div class="photo-shade"></div>
          <span class="image-tag"><span aria-hidden="true">✦</span> PICTNIQ LAND</span>
        </div>
        <div class="location-stamp"><span aria-hidden="true">⌖</span><span>Patuk, Gunungkidul<br><strong>Yogyakarta, Indonesia</strong></span></div>
        <div class="sun-doodle" aria-hidden="true">✳</div>
      </div>
    </section>

    <section class="gallery-section section-wrap" id="galeri">
      <div class="section-heading">
        <div><span class="section-kicker">DOKUMENTASI KEGIATAN</span><h2>Momen Seru <em>di PICTNIQ.</em></h2></div>
      </div>
      <div class="gallery-grid">
        <button class="gallery-card" type="button" data-full="dokumentasi%201.jpeg" aria-label="Perbesar foto bersepeda bersama teman">
          <img src="dokumentasi%201.jpeg" alt="Empat teman bersepeda bersama di area wisata" loading="lazy">
        </button>
        <button class="gallery-card" type="button" data-full="dokumentasi%202.jpeg" aria-label="Perbesar foto berpose bersama di atas sepeda">
          <img src="dokumentasi%202.jpeg" alt="Teman-teman berpose bersama di atas sepeda" loading="lazy">
        </button>
        <button class="gallery-card" type="button" data-full="dokumentasi%204.jpeg" aria-label="Perbesar foto kebersamaan saat bersepeda">
          <img src="dokumentasi%204.jpeg" alt="Teman-teman duduk dan berfoto di atas sepeda" loading="lazy">
        </button>
        <button class="gallery-card" type="button" data-full="dokumentasi%207.jpeg" aria-label="Perbesar foto teman-teman bersama sepeda">
          <img src="dokumentasi%207.jpeg" alt="Sekelompok teman berpose bersama dengan sepeda" loading="lazy">
        </button>
        <button class="gallery-card" type="button" data-full="dokumentasi%205.jpeg" aria-label="Perbesar foto bersama maskot PICTNIQ">
          <img src="dokumentasi%205.jpeg" alt="Pengunjung berpose di samping maskot merah muda PICTNIQ" loading="lazy">
        </button>
        <button class="gallery-card" type="button" data-full="dokumentasi%206.jpeg" aria-label="Perbesar foto bergaya bersama maskot PICTNIQ">
          <img src="dokumentasi%206.jpeg" alt="Pengunjung bergaya di samping maskot merah muda PICTNIQ" loading="lazy">
        </button>
      </div>
    </section>

    <section class="video-section" id="video">
      <div class="section-wrap video-inner">
        <a class="video-cover" href="https://youtu.be/IM67h0iDEr0?si=QPj22avwU18TkEYQ" target="_blank" rel="noreferrer" aria-label="Tonton video PICTNIQ Land Jogja di YouTube">
          <img src="https://assets.pikiran-rakyat.com/crop/0x0%3A0x0/x/photo/2025/04/25/3777701648.jpg" alt="Spot tematik PICTNIQ Land Jogja" loading="lazy">
          <span class="play-button" aria-hidden="true">▶</span><span class="video-duration">TONTON DI YOUTUBE ↗</span>
        </a>
        <div class="video-copy"><span class="section-kicker">VIDEO</span><h2>Lihat suasana<br><em>PICTNIQ.</em></h2></div>
        <span class="video-spark" aria-hidden="true">✳</span>
      </div>
    </section>

    <section class="packages-section section-wrap" id="paket">
      <div class="section-heading package-heading">
        <div><span class="section-kicker">PICTNIQ LAND</span><h2>Pilih aktivitas <em>favoritmu.</em></h2></div>
        <p>Tiket masuk dan paket foto di PICTNIQ.</p>
      </div>

      <?php if ($databaseError): ?>
        <p class="database-notice" role="status"><?= h($databaseError) ?></p>
      <?php elseif (!$packages): ?>
        <p class="database-notice" role="status">Data paket wisata belum tersedia di database.</p>
      <?php else: ?>
        <?php $featuredPackage = $packages[0]; ?>
        <article class="photo-package">
          <div class="photo-package-image">
            <img src="<?= h($featuredPackage['gambar_url']) ?>" alt="<?= h($featuredPackage['nama']) ?> di PICTNIQ Land" loading="lazy">
          </div>
          <div class="photo-package-content">
            <span class="section-kicker">PAKET PILIHAN</span>
            <div class="photo-package-title"><h3><?= h($featuredPackage['nama']) ?></h3></div>
            <p><?= h($featuredPackage['deskripsi']) ?></p>
            <div class="photo-package-bottom">
              <strong>Mulai <?= rupiah((int) $featuredPackage['harga_mulai']) ?></strong>
              <div class="featured-package-links">
                <a href="https://travel.tribunnews.com/destinasi/145519/pictniq-jogja-punya-paket-foto-mulai-rp-20000-ada-wahana-dan-voucher" target="_blank" rel="noreferrer">Info paket <span aria-hidden="true">↗</span></a>
                <a href="<?= h($featuredPackage['video_url']) ?>" target="_blank" rel="noreferrer">Video promosi <span aria-hidden="true">↗</span></a>
              </div>
            </div>
            <button class="package-book-button" type="button" data-book-package="<?= (int) $featuredPackage['id'] ?>">Pesan sesi foto</button>
          </div>
        </article>

        <div class="ticket-subheading">
          <h3>Paket dan tiket masuk</h3>
          <p>Pilih sesi tiket sesuai hari dan waktu kunjungan.</p>
        </div>
        <div class="package-grid">
          <?php foreach (array_slice($packages, 1) as $index => $package): ?>
            <article class="package-card">
              <div class="package-image">
                <img src="<?= h($package['gambar_url']) ?>" alt="<?= h($package['nama']) ?>" loading="lazy">
                <span class="package-number"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
              </div>
              <div class="package-content">
                <div class="package-meta"><span>PICTNIQ LAND</span><span>PAKET WISATA</span></div>
                <h3><?= h($package['nama']) ?></h3>
                <p><?= h($package['deskripsi']) ?></p>
                <div class="package-price"><strong><?= rupiah((int) $package['harga_mulai']) ?> <small>/ <?= h($package['satuan_harga']) ?></small></strong></div>
                <div class="package-actions">
                  <div class="package-card-links">
                    <a class="package-link" href="<?= h($package['video_url']) ?>" target="_blank" rel="noreferrer">Video promosi <span aria-hidden="true">↗</span></a>
                    <a class="package-link" href="https://www.traveloka.com/id-id/activities/indonesia/product/pictniq-tourist-park-4814989778554" target="_blank" rel="noreferrer">Lihat tiket <span aria-hidden="true">↗</span></a>
                  </div>
                  <button class="package-book-button" type="button" data-book-package="<?= (int) $package['id'] ?>">Pesan tiket</button>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <p class="package-note">Jadwal dan harga dapat berubah saat promo atau hari libur. Cek detail terbaru sebelum berkunjung melalui <a href="https://www.traveloka.com/id-id/activities/indonesia/product/pictniq-tourist-park-4814989778554" target="_blank" rel="noreferrer">mitra tiket PICTNIQ</a>.</p>
    </section>

    <section class="orders-section section-wrap" id="pemesanan">
      <div class="section-heading">
        <div><span class="section-kicker">PENGELOLAAN PESANAN</span><h2>Daftar <em>pesanan wisata.</em></h2></div>
        <p>Pesanan yang tersimpan bisa diperbarui atau dihapus.</p>
      </div>
      <?php if ($statusMessage): ?>
        <p class="notice notice-success" role="status"><?= h($statusMessage) ?></p>
      <?php endif; ?>
      <?php if ($formErrors): ?>
        <div class="notice notice-error" role="alert">
          <strong>Pesanan belum tersimpan.</strong>
          <ul><?php foreach ($formErrors as $formError): ?><li><?= h($formError) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>
      <?php if ($databaseError): ?>
        <p class="database-notice" role="status"><?= h($databaseError) ?></p>
      <?php elseif (!$orders): ?>
        <div class="empty-orders"><span class="section-kicker">BELUM ADA PESANAN</span><p>Pesanan baru akan tampil di sini setelah formulir dikirim.</p></div>
      <?php else: ?>
        <div class="order-table-wrap">
          <table class="orders-table">
            <thead><tr><th>Nama</th><th>Nomor HP</th><th>Paket</th><th>Tanggal kunjungan</th><th>Jumlah</th><th>Harga / unit</th><th>Total</th><th>Aksi</th></tr></thead>
            <tbody>
              <?php foreach ($orders as $order): ?>
                <tr>
                  <td><?= h($order['nama_pemesan']) ?></td>
                  <td><?= h($order['nomor_hp']) ?></td>
                  <td><?= h($order['nama_paket']) ?></td>
                  <td><?= h((new DateTimeImmutable($order['tanggal_pesan']))->format('d/m/Y')) ?></td>
                  <td><?= (int) $order['jumlah_peserta'] ?> <?= $order['satuan_harga'] === 'per paket' ? 'sesi foto' : 'orang' ?></td>
                  <td><?= rupiah((int) $order['harga_paket']) ?></td>
                  <td><strong><?= rupiah((int) $order['total_tagihan']) ?></strong></td>
                  <td>
                    <div class="order-actions">
                      <a class="action-button action-edit" href="?edit=<?= (int) $order['id'] ?>#pemesanan">Edit</a>
                      <form method="post" class="delete-order-form">
                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                        <button class="action-button action-delete" type="submit">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </main>

  <footer class="site-footer">
    <a class="brand footer-brand" href="#beranda"><span class="brand-mark" aria-hidden="true">P</span><span>pictniq<span class="brand-dot">.</span></span></a>
    <div class="footer-location">
      <span>LOKASI</span>
      <a href="https://maps.google.com/?q=PICTNIQ+Land+Gunungkidul" target="_blank" rel="noreferrer">Patuk, Gunungkidul, Yogyakarta ↗</a>
    </div>
    <a class="footer-video" href="https://youtu.be/IM67h0iDEr0?si=QPj22avwU18TkEYQ" target="_blank" rel="noreferrer">YouTube ↗</a>
    <span class="copyright">© <span id="year"></span> PICTNIQ Jogja</span>
    <a href="#beranda" class="back-top">Ke atas ↑</a>
  </footer>

  <dialog class="booking-dialog" id="booking-dialog" aria-labelledby="booking-title" data-open="<?= $openBookingDialog ? 'true' : 'false' ?>">
    <div class="booking-dialog-heading">
      <div><span class="section-kicker">RESERVASI PICTNIQ</span><h2 id="booking-title"><?= $formValues['id'] !== '' ? 'Ubah pesanan tiket' : 'Rencanakan kunjunganmu' ?></h2></div>
      <button class="booking-dialog-close" type="button" aria-label="Tutup formulir">×</button>
    </div>
    <form class="booking-form" id="booking-form" method="post">
      <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= h($formValues['id']) ?>">
      <div class="booking-layout">
        <div class="booking-details">
          <label class="form-field booking-package-choice">
            <span>Pilih tiket atau paket foto</span>
            <select name="paket_id" id="booking-package" required>
              <option value="">Pilih paket</option>
              <?php foreach ($bookablePackages as $package): ?>
                <?php
                  $packageNameLower = strtolower($package['nama']);
                  $packageDayType = strpos($packageNameLower, 'weekday') !== false ? 'weekday' : (strpos($packageNameLower, 'weekend') !== false ? 'weekend' : '');
                  $packageUnit = $package['satuan_harga'] === 'per paket' ? 'session' : 'visitor';
                  $packageUnitLabel = $packageUnit === 'session' ? 'sesi foto' : 'orang';
                ?>
                <option value="<?= (int) $package['id'] ?>" data-name="<?= h($package['nama']) ?>" data-price="<?= (int) $package['harga_mulai'] ?>" data-unit="<?= h($packageUnit) ?>" data-schedule="<?= h($packageDayType) ?>" <?= (string) $formValues['paket_id'] === (string) $package['id'] ? 'selected' : '' ?>><?= h($package['nama']) ?> · <?= rupiah((int) $package['harga_mulai']) ?>/<?= h($packageUnitLabel) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <div class="form-grid">
            <label class="form-field"><span>Nama pemesan</span><input name="nama_pemesan" type="text" maxlength="120" autocomplete="name" value="<?= h($formValues['nama_pemesan']) ?>" required></label>
            <label class="form-field"><span>Nomor HP</span><input name="nomor_hp" type="tel" maxlength="25" autocomplete="tel" value="<?= h($formValues['nomor_hp']) ?>" required></label>
            <label class="form-field"><span>Tanggal kunjungan</span><input name="tanggal_pesan" id="booking-date" type="date" min="<?= date('Y-m-d') ?>" value="<?= h($formValues['tanggal_pesan']) ?>" required></label>
          <label class="form-field"><span id="booking-quantity-label">Jumlah pengunjung</span><input name="jumlah_peserta" id="booking-participants" type="number" min="1" max="500" value="<?= h($formValues['jumlah_peserta']) ?>" required></label>
          </div>
          <p class="booking-hint" id="booking-hint">Pilih sesi untuk melihat jadwal dan harga.</p>
        </div>
        <aside class="ticket-slip" aria-live="polite">
          <div class="ticket-slip-brand"><span>PICTNIQ</span><span id="ticket-summary-badge">KUNJUNGAN</span></div>
          <span class="ticket-slip-kicker">RINGKASAN KUNJUNGAN</span>
          <h3 id="ticket-summary-package">Pilih paket</h3>
          <p id="ticket-summary-schedule">Spot foto dan panorama PICTNIQ Land</p>
          <div class="ticket-slip-detail"><span>Tanggal</span><strong id="ticket-summary-date"><?= h(date('d/m/Y')) ?></strong></div>
          <div class="ticket-slip-detail"><span id="ticket-summary-quantity-label">Pengunjung</span><strong id="ticket-summary-count">1 orang</strong></div>
          <div class="ticket-slip-detail"><span id="ticket-summary-price-label">Harga per tiket</span><strong id="ticket-summary-unit-price">Rp0</strong></div>
          <div class="ticket-slip-total"><span>Total</span><strong id="ticket-summary-total">Rp0</strong></div>
          <p class="ticket-slip-note" id="ticket-summary-note">Pilih paket untuk melihat rincian pesanan.</p>
        </aside>
      </div>
      <p class="booking-form-error" id="booking-form-error" aria-live="polite"></p>
      <div class="booking-form-actions"><button class="button button-dark" type="submit">Simpan pesanan</button></div>
    </form>
  </dialog>

  <dialog class="lightbox" aria-label="Pratinjau foto">
    <button class="lightbox-close" type="button" aria-label="Tutup foto">×</button>
    <img src="" alt="">
  </dialog>
</body>
</html>
