<?php
$status = $_GET['status'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Pendaftaran Siswa Baru | SMK Coding</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<main class="page-wrapper">
    <section class="form-card">

        <div class="card-header">
            <span class="eyebrow">SMK CODING</span>
            <h1>Formulir Pendaftaran</h1>
            <p>Lengkapi data diri di bawah ini untuk mendaftar sebagai siswa baru.</p>
        </div>

        <?php if ($status === 'sukses'): ?>
            <div class="alert alert-success">
                Pendaftaran berhasil! Data kamu sudah tersimpan.
            </div>

        <?php elseif ($status === 'gagal'): ?>
            <div class="alert alert-error">
                Pendaftaran gagal. Silakan coba kembali.
            </div>
        <?php endif; ?>

        <form action="proses-pendaftaran-2.php" method="POST">

            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input
                    type="text"
                    id="nama"
                    name="nama"
                    placeholder="Masukkan nama lengkap"
                    maxlength="64"
                    required
                >
            </div>

            <div class="form-group">
                <label for="alamat">Alamat</label>
                <textarea
                    id="alamat"
                    name="alamat"
                    rows="3"
                    maxlength="255"
                    placeholder="Masukkan alamat lengkap"
                    required
                ></textarea>
            </div>

            <fieldset class="form-group">
                <legend>Jenis Kelamin</legend>

                <div class="radio-options">
                    <label class="choice">
                        <input
                            type="radio"
                            name="jenis_kelamin"
                            value="laki-laki"
                            required
                        >
                        <span>Laki-laki</span>
                    </label>

                    <label class="choice">
                        <input
                            type="radio"
                            name="jenis_kelamin"
                            value="perempuan"
                        >
                        <span>Perempuan</span>
                    </label>
                </div>
            </fieldset>

            <div class="form-group">
                <label for="agama">Agama</label>

                <select id="agama" name="agama" required>
                    <option value="">Pilih Agama</option>
                    <option value="Islam">Islam</option>
                    <option value="Kristen">Kristen</option>
                    <option value="Hindu">Hindu</option>
                    <option value="Budha">Budha</option>
                    <option value="Atheis">Atheis</option>
                </select>
            </div>

            <div class="form-group">
                <label for="sekolah_asal">Sekolah Asal</label>

                <input
                    type="text"
                    id="sekolah_asal"
                    name="sekolah_asal"
                    placeholder="Masukkan nama sekolah asal"
                    maxlength="64"
                    required
                >
            </div>

            <button type="submit" name="daftar" class="submit-button">
                Daftar Sekarang
            </button>

        </form>

        <p class="card-footer">
            Pastikan seluruh data yang dimasukkan sudah benar.
        </p>

    </section>
</main>

</body>
</html>