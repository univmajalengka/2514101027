<?php
function kembaliKeForm($status)
{
    header('Location: form-daftar.php?status=' . rawurlencode($status));
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    kembaliKeForm('tidak-valid');
}

mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/koneksi.php';

$nama = trim($_POST['nama'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');
$jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
$agama = $_POST['agama'] ?? '';
$sekolah_asal = trim($_POST['sekolah_asal'] ?? '');

$jenis_kelamin_valid = ['laki-laki', 'perempuan'];
$agama_valid = ['Islam', 'Kristen', 'Hindu', 'Budha', 'Atheis'];

if (
    $nama === '' ||
    $alamat === '' ||
    $sekolah_asal === '' ||
    !in_array($jenis_kelamin, $jenis_kelamin_valid, true) ||
    !in_array($agama, $agama_valid, true) ||
    strlen($nama) > 256 ||
    strlen($alamat) > 1020 ||
    strlen($sekolah_asal) > 256
) {
    kembaliKeForm('tidak-valid');
}

$sql = 'INSERT INTO calon_siswa (nama, alamat, jenis_kelamin, agama, sekolah_asal) VALUES (?, ?, ?, ?, ?)';
$stmt = mysqli_prepare($db, $sql);

if ($stmt === false) {
    error_log('Gagal menyiapkan query pendaftaran: ' . mysqli_error($db));
    kembaliKeForm('gagal');
}

mysqli_stmt_bind_param($stmt, 'sssss', $nama, $alamat, $jenis_kelamin, $agama, $sekolah_asal);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    mysqli_close($db);
    header('Location: index.php?status=sukses');
    exit;
}

error_log('Gagal menyimpan pendaftaran: ' . mysqli_stmt_error($stmt));
mysqli_stmt_close($stmt);
mysqli_close($db);
kembaliKeForm('gagal');
