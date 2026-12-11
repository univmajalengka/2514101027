<?php
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/koneksi.php';

$status = $_GET['status'] ?? '';
$pesan = $status === 'sukses' ? 'The application has been added to the Hogwarts register.' : '';

$hasilStatistik = mysqli_query(
    $db,
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(jenis_kelamin = 'laki-laki'), 0) AS laki_laki,
        COALESCE(SUM(jenis_kelamin = 'perempuan'), 0) AS perempuan
     FROM calon_siswa"
);

if ($hasilStatistik === false) {
    http_response_code(500);
    die('The admissions register is unavailable. Make sure the calon_siswa table exists.');
}

$statistik = mysqli_fetch_assoc($hasilStatistik);
$totalPendaftar = (int) $statistik['total'];
$totalLakiLaki = (int) $statistik['laki_laki'];
$totalPerempuan = (int) $statistik['perempuan'];

$hasilPendaftar = mysqli_query(
    $db,
    'SELECT id, nama, sekolah_asal, jenis_kelamin, agama
     FROM calon_siswa
     ORDER BY id DESC
     LIMIT 10'
);

if ($hasilPendaftar === false) {
    http_response_code(500);
    die('Student applications could not be loaded from the Hogwarts register.');
}

$pendaftar = [];
while ($baris = mysqli_fetch_assoc($hasilPendaftar)) {
    $pendaftar[] = $baris;
}

$genderLabels = ['laki-laki' => 'Male', 'perempuan' => 'Female'];
$religionLabels = ['Kristen' => 'Christian', 'Budha' => 'Buddhist', 'Atheis' => 'Atheist'];

mysqli_close($db);

function e(string $nilai): string
{
    return htmlspecialchars($nilai, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hogwarts Admissions Register</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-page">
    <div class="page">
        <header class="top">
            <a class="brand" href="index.php">
                <span class="brand-mark" aria-hidden="true">H</span>
                <span class="brand-name"><strong>HOGWARTS</strong><span>School of Witchcraft and Wizardry</span></span>
            </a>
            <span class="top-note">Admissions register / 01</span>
        </header>

        <main>
            <section class="intro">
                <div>
                    <p class="eyebrow">Admissions office</p>
                    <h1>Hogwarts<br>register.</h1>
                    <p class="intro-copy">Student applications are kept in this register.</p>
                    <a class="add-link" href="form-daftar.php">New application <span aria-hidden="true">&rarr;</span></a>
                </div>
                <div class="stamp" aria-label="Hogwarts">
                    <span>H</span>
                    <span>HOGWARTS</span>
                </div>
            </section>

            <?php if ($pesan !== ''): ?>
                <p class="flash" role="status"><?= e($pesan); ?></p>
            <?php endif; ?>

            <section class="summary" aria-label="Applicant totals">
                <div class="summary-item"><span>All students</span><strong><?= number_format($totalPendaftar, 0, ',', '.'); ?></strong></div>
                <div class="summary-item"><span>Male students</span><strong><?= number_format($totalLakiLaki, 0, ',', '.'); ?></strong></div>
                <div class="summary-item"><span>Female students</span><strong><?= number_format($totalPerempuan, 0, ',', '.'); ?></strong></div>
            </section>

            <section id="daftar-pendaftar" aria-labelledby="list-title">
                <div class="list-head">
                    <div>
                        <h2 id="list-title">Recent applications</h2>
                        <p>Showing the 10 latest names in the register.</p>
                    </div>
                    <?php if (count($pendaftar) > 0): ?>
                        <label class="search">
                            <input type="search" id="cari" placeholder="Search name or school..." aria-label="Search name or school">
                        </label>
                    <?php endif; ?>
                </div>

                <?php if (count($pendaftar) > 0): ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th class="number" scope="col">No.</th>
                                    <th scope="col">Student</th>
                                    <th scope="col">Previous school</th>
                                    <th class="optional" scope="col">Gender</th>
                                    <th class="optional" scope="col">Religion</th>
                                </tr>
                            </thead>
                            <tbody id="baris-pendaftar">
                                <?php foreach ($pendaftar as $calon): ?>
                                    <tr>
                                        <td class="number">#<?= str_pad((string) $calon['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                        <td class="name"><?= e($calon['nama']); ?></td>
                                        <td><?= e($calon['sekolah_asal']); ?></td>
                                        <td class="gender optional"><?= e($genderLabels[$calon['jenis_kelamin']] ?? ucfirst($calon['jenis_kelamin'])); ?></td>
                                        <td class="optional"><?= e($religionLabels[$calon['agama']] ?? $calon['agama']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="no-results" id="no-results">No matching applicants found.</p>
                    <div class="list-foot">
                        <span><?= count($pendaftar); ?> rows shown</span>
                        <span><?= number_format($totalPendaftar, 0, ',', '.'); ?> applications recorded</span>
                    </div>
                <?php else: ?>
                    <div class="empty">No applications yet. Send the first letter to Hogwarts.</div>
                <?php endif; ?>
            </section>
        </main>

        <footer>Hogwarts <span aria-hidden="true">&middot;</span> Admissions register</footer>
    </div>

    <script>
        const cari = document.getElementById('cari');
        const baris = document.querySelectorAll('#baris-pendaftar tr');
        const kosong = document.getElementById('no-results');

        if (cari) {
            cari.addEventListener('input', function () {
                const kata = cari.value.trim().toLocaleLowerCase('id');
                let cocok = 0;

                baris.forEach(function (barisData) {
                    const tampilkan = barisData.textContent.toLocaleLowerCase('id').includes(kata);
                    barisData.hidden = !tampilkan;
                    if (tampilkan) cocok++;
                });

                kosong.style.display = cocok === 0 ? 'block' : 'none';
            });
        }
    </script>
</body>
</html>
