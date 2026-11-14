<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
/**
 * @param int $totalBelanja
 * @return int|float
 */
function hitungDiskon($totalBelanja)
{
    if ($totalBelanja >= 100000) {
        return $totalBelanja * 0.10;
    }

    if ($totalBelanja >= 50000) {
        return $totalBelanja * 0.05;
    }

    return 0;
}

/**
 * @param int|float $jumlah
 * @return string
 */
function formatRupiah($jumlah)
{
    return 'Rp ' . number_format($jumlah, 0, ',', '.');
}

if (!isset($_SESSION['riwayatDiskon'])) {
    $_SESSION['riwayatDiskon'] = [];
}

// Riwayat lama tidak memiliki tanggal dan jam, jadi hanya pertahankan yang baru.
$_SESSION['riwayatDiskon'] = array_values(array_filter(
    $_SESSION['riwayatDiskon'],
    function ($riwayat) {
        return is_array($riwayat) && isset($riwayat['waktu']);
    }
));

$nilaiInput = '';
$pesanError = '';
$hasilDitampilkan = false;
$totalBelanja = 0;
$diskon = 0;
$totalBayar = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nilaiInput = trim($_POST['totalBelanja'] ?? '');
    $angkaInput = str_replace(['.', ',', ' '], '', $nilaiInput);

    if ($nilaiInput === '' || $angkaInput === '' || !ctype_digit($angkaInput)) {
        $pesanError = 'Masukkan angka saja, contoh: 1000000 atau 1.000.000.';
    } else {
        $totalBelanja = (int) $angkaInput;
        $diskon = hitungDiskon($totalBelanja);
        $totalBayar = $totalBelanja - $diskon;
        $hasilDitampilkan = true;
        array_unshift($_SESSION['riwayatDiskon'], [
            'totalBelanja' => $totalBelanja,
            'diskon' => $diskon,
            'totalBayar' => $totalBayar,
            'waktu' => date('d/m/Y H:i:s'),
        ]);
        $_SESSION['riwayatDiskon'] = array_slice($_SESSION['riwayatDiskon'], 0, 10);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Diskon Belanja</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="page-shell">
        <section class="card">
            <p class="eyebrow">Belanja lebih hemat</p>
            <h1>Cek Diskon Belanja</h1>
            <p class="intro">Masukkan total belanja untuk melihat diskon dan jumlah yang perlu dibayar.</p>

            <form class="calculator-form" method="post">
                <label for="totalBelanja">Total belanja (Rupiah)</label>
                <input
                    type="text"
                    inputmode="numeric"
                    id="totalBelanja"
                    name="totalBelanja"
                    placeholder="Masukkan nominal"
                    value="<?= htmlspecialchars($nilaiInput, ENT_QUOTES, 'UTF-8'); ?>"
                    required
                >
                <button type="submit">Hitung diskon</button>
            </form>

            <?php if ($pesanError !== ''): ?>
                <p class="error" role="alert"><?= htmlspecialchars($pesanError, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <?php if ($hasilDitampilkan): ?>
                <section class="result" aria-live="polite">
                    <h2>Rincian belanja</h2>
                    <div class="result-row">
                        <span>Total belanja</span>
                        <strong><?= formatRupiah($totalBelanja); ?></strong>
                    </div>
                    <div class="result-row">
                        <span>Diskon</span>
                        <strong><?= formatRupiah($diskon); ?></strong>
                    </div>
                    <div class="result-row result-total">
                        <span>Total yang dibayar</span>
                        <strong><?= formatRupiah($totalBayar); ?></strong>
                    </div>
                </section>
            <?php endif; ?>

            <?php if (!empty($_SESSION['riwayatDiskon'])): ?>
                <section class="history">
                    <div class="history-heading">
                        <h2>Riwayat perhitungan</h2>
                        <span>Tanggal dan waktu</span>
                    </div>
                    <div class="history-list">
                        <?php foreach ($_SESSION['riwayatDiskon'] as $riwayat): ?>
                            <article class="history-item">
                                <div class="history-item-heading">
                                    <span><?= htmlspecialchars($riwayat['waktu'] ?? 'Waktu sebelumnya tidak tersedia', ENT_QUOTES, 'UTF-8'); ?></span>
                                    <strong><?= formatRupiah($riwayat['totalBelanja']); ?></strong>
                                </div>
                                <p>Diskon <?= formatRupiah($riwayat['diskon']); ?> | Total bayar <?= formatRupiah($riwayat['totalBayar']); ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </section>
    </main>
    <script>
        const hargaInput = document.getElementById('totalBelanja');

        function formatAngkaInput(nilai) {
            const angka = nilai.replace(/\D/g, '');
            return angka.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        hargaInput.value = formatAngkaInput(hargaInput.value);

        hargaInput.addEventListener('input', function () {
            const posisiKursor = hargaInput.selectionStart;
            const digitSebelumKursor = hargaInput.value
                .slice(0, posisiKursor)
                .replace(/\D/g, '').length;

            hargaInput.value = formatAngkaInput(hargaInput.value);

            let posisiBaru = 0;
            let jumlahDigit = 0;
            while (posisiBaru < hargaInput.value.length && jumlahDigit < digitSebelumKursor) {
                if (/\d/.test(hargaInput.value[posisiBaru])) {
                    jumlahDigit++;
                }
                posisiBaru++;
            }

            hargaInput.setSelectionRange(posisiBaru, posisiBaru);
        });
    </script>
</body>
</html>