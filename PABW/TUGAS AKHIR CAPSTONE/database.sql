CREATE DATABASE IF NOT EXISTS pictniq_capstone
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE pictniq_capstone;

CREATE TABLE IF NOT EXISTS paket_wisata (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama VARCHAR(120) NOT NULL,
  deskripsi TEXT NOT NULL,
  gambar_url VARCHAR(500) NOT NULL,
  video_url VARCHAR(500) NOT NULL,
  harga_mulai INT UNSIGNED NOT NULL DEFAULT 0,
  satuan_harga VARCHAR(40) NOT NULL DEFAULT 'per orang',
  urutan SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pemesanan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  paket_id INT UNSIGNED NOT NULL,
  nama_pemesan VARCHAR(120) NOT NULL,
  nomor_hp VARCHAR(25) NOT NULL,
  tanggal_pesan DATE NOT NULL,
  durasi_hari SMALLINT UNSIGNED NOT NULL,
  jumlah_peserta SMALLINT UNSIGNED NOT NULL,
  layanan_json TEXT NOT NULL,
  harga_paket BIGINT UNSIGNED NOT NULL,
  total_tagihan BIGINT UNSIGNED NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pemesanan_tanggal (tanggal_pesan),
  CONSTRAINT fk_pemesanan_paket
    FOREIGN KEY (paket_id) REFERENCES paket_wisata (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO paket_wisata
  (nama, deskripsi, gambar_url, video_url, harga_mulai, satuan_harga, urutan)
SELECT seed.nama, seed.deskripsi, seed.gambar_url, seed.video_url,
       seed.harga_mulai, seed.satuan_harga, seed.urutan
FROM (
  SELECT 'Foto bersama fotografer' AS nama,
         'Jasa fotografer untuk sesi foto 30 menit, dengan harga mulai Rp20.000.' AS deskripsi,
         'https://assets.pikiran-rakyat.com/crop/0x0%3A0x0/1200x675/webp/photo/2025/04/14/1753567795.jpg' AS gambar_url,
         'https://youtu.be/IM67h0iDEr0' AS video_url,
         20000 AS harga_mulai, 'per paket' AS satuan_harga, 1 AS urutan
  UNION ALL SELECT 'Tiket pagi weekday',
         'Tiket masuk untuk kunjungan pagi pada hari biasa, pukul 08.00–16.00.',
         'https://assets.promediateknologi.id/crop/0x0%3A0x0/0x0/webp/photo/p3/126/2025/04/08/Pictniq-2935170033.jpg',
         'https://youtu.be/IM67h0iDEr0', 35000, 'per orang', 2
  UNION ALL SELECT 'Tiket sore weekday',
         'Tiket masuk untuk kunjungan sore pada hari biasa, pukul 16.00–20.00.',
         'https://assets.pikiran-rakyat.com/crop/0x0%3A0x0/1200x675/webp/photo/2025/04/14/1753567795.jpg',
         'https://youtu.be/IM67h0iDEr0', 40000, 'per orang', 3
  UNION ALL SELECT 'Tiket pagi weekend',
         'Tiket masuk kunjungan pagi akhir pekan. Jumat–Sabtu 08.00–16.00; Minggu 06.30–16.00.',
         'https://assets.promediateknologi.id/crop/0x0%3A0x0/1200x0/webp/photo/p3/126/2025/04/10/Penampakan-PICTNIQ-Land-Gunungkidul-dari-atas-4058584452.jpg',
         'https://youtu.be/IM67h0iDEr0', 40000, 'per orang', 4
  UNION ALL SELECT 'Tiket sore weekend',
         'Tiket masuk untuk kunjungan sore pada akhir pekan, pukul 16.00–21.00.',
         'https://image.idn.media/post/20250405/1000364038-759160577ba6e08b02b9cea2a6d29d8f-83799b19b6f41215950aef629cd731b0.jpg',
         'https://youtu.be/IM67h0iDEr0', 50000, 'per orang', 5
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM paket_wisata LIMIT 1);

UPDATE paket_wisata
SET deskripsi = 'Tiket masuk kunjungan pagi akhir pekan. Jumat–Sabtu 08.00–16.00; Minggu 06.30–16.00.'
WHERE nama = 'Tiket pagi weekend';

UPDATE paket_wisata
SET deskripsi = 'Jasa fotografer untuk sesi foto 30 menit, dengan harga mulai Rp20.000.'
WHERE nama = 'Foto bersama fotografer';
