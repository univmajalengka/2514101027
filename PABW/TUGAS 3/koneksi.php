<?php
mysqli_report(MYSQLI_REPORT_OFF);

$server = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';
$nama_database = getenv('DB_NAME') ?: 'pendaftaran_siswa';

$db = @mysqli_connect($server, $user, $password, $nama_database);

if (!$db) {
    http_response_code(500);
    die('Gagal terhubung dengan database: ' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8'));
}

mysqli_set_charset($db, 'utf8mb4');
