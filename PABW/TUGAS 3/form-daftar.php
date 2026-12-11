<?php
$status = $_GET['status'] ?? '';
$pesan = '';

if ($status === 'sukses') {
    $pesan = 'Your application has been added to the Hogwarts register.';
} elseif ($status === 'tidak-valid') {
    $pesan = 'Please complete every field before sending your letter.';
} elseif ($status === 'gagal') {
    $pesan = 'Your letter could not be delivered. Check the database connection.';
}
?>
<!DOCTYPE html>
    <html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hogwarts Student Application</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="application-page">
    <main>
        <div class="layout">
            <aside class="visual" aria-label="Hogwarts admissions">
                <div class="school-mark">
                    <span class="mark-box" aria-hidden="true">H</span>
                    <span>HOGWARTS</span>
                </div>

                <div class="castle-art" aria-hidden="true">
                    <img src="akademi.jpg" alt="">
                </div>

                <div class="visual-copy">
                    <small>Student admissions</small>
                    <h2>Hogwarts is waiting for you.</h2>
                </div>

                <div class="visual-foot">
                    <span>Owl post</span>
                    <span>Hogwarts / 01</span>
                </div>
            </aside>

            <section class="form-panel" aria-labelledby="judul-formulir">
                <a class="back-link" href="index.php"><span aria-hidden="true">←</span> Back to admissions register</a>

                <div class="form-heading">
                    <p class="eyebrow">Hogwarts · 01</p>
                    <h1 id="judul-formulir">Student application</h1>
                </div>

                <?php if ($pesan !== ''): ?>
                    <p class="notice <?= $status === 'sukses' ? '' : 'error'; ?>" role="status">
                        <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                <?php endif; ?>

                <form action="proses-pendaftaran-2.php" method="post">
                    <div class="form-grid">
                        <div class="field full">
                            <label for="nama">Full name</label>
                            <input type="text" id="nama" name="nama" maxlength="64" autocomplete="name" required>
                        </div>

                        <div class="field full">
                            <label for="alamat">Address</label>
                            <textarea id="alamat" name="alamat" maxlength="255" autocomplete="street-address" required></textarea>
                        </div>

                        <fieldset class="field">
                            <legend>Gender</legend>
                            <div class="choices">
                                <label class="choice"><input type="radio" name="jenis_kelamin" value="laki-laki" required> Male</label>
                                <label class="choice"><input type="radio" name="jenis_kelamin" value="perempuan" required> Female</label>
                            </div>
                        </fieldset>

                        <div class="field">
                            <label for="agama">Religion</label>
                            <select id="agama" name="agama" required>
                                <option value="" selected disabled>Choose a religion</option>
                                <option value="Islam">Islam</option>
                                <option value="Kristen">Christian</option>
                                <option value="Hindu">Hindu</option>
                                <option value="Budha">Buddhist</option>
                                <option value="Atheis">Atheist</option>
                            </select>
                        </div>

                        <div class="field full">
                            <label for="sekolah_asal">Previous school</label>
                            <input type="text" id="sekolah_asal" name="sekolah_asal" maxlength="64" required>
                        </div>
                    </div>

                    <button type="submit" name="daftar" value="1">Send application <span aria-hidden="true">→</span></button>
                </form>
            </section>
        </div>
    </main>
</body>
</html>
