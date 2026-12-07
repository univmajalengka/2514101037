
<?php
require_once 'database.php';
require_once 'functions.php';

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Membuat tabel pengaturan jika belum tersedia
mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT NOT NULL
    )
");

// Pengaturan default
$pengaturanDefault = [
    'store_name' => 'NORWIN STORE',
    'store_address' => '',
    'store_phone' => '',
    'store_email' => '',
    'currency' => 'IDR'
];

// Memasukkan pengaturan default jika belum tersedia
foreach ($pengaturanDefault as $key => $value) {
    $stmt = mysqli_prepare($conn, "
        INSERT IGNORE INTO settings (setting_key, setting_value)
        VALUES (?, ?)
    ");

    mysqli_stmt_bind_param($stmt, "ss", $key, $value);
    mysqli_stmt_execute($stmt);
}

// Proses penyimpanan pengaturan
$pesan = '';
$jenisPesan = 'success';

if (isset($_POST['simpan_pengaturan'])) {

    $namaToko = trim($_POST['store_name'] ?? '');
    $alamat = trim($_POST['store_address'] ?? '');
    $telepon = trim($_POST['store_phone'] ?? '');
    $email = trim($_POST['store_email'] ?? '');
    $mataUang = $_POST['currency'] ?? 'IDR';

    $mataUangValid = ['IDR'];

    if ($namaToko === '') {
        $pesan = 'Nama toko tidak boleh kosong.';
        $jenisPesan = 'error';

    } elseif (!in_array($mataUang, $mataUangValid, true)) {
        $pesan = 'Mata uang tidak valid.';
        $jenisPesan = 'error';

    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = 'Format email tidak valid.';
        $jenisPesan = 'error';

    } else {

        $dataPengaturan = [
            'store_name' => $namaToko,
            'store_address' => $alamat,
            'store_phone' => $telepon,
            'store_email' => $email,
            'currency' => $mataUang
        ];

        mysqli_begin_transaction($conn);

        try {

            foreach ($dataPengaturan as $key => $value) {

                $stmt = mysqli_prepare($conn, "
                    INSERT INTO settings (setting_key, setting_value)
                    VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE
                    setting_value = VALUES(setting_value)
                ");

                mysqli_stmt_bind_param($stmt, "ss", $key, $value);

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception('Gagal menyimpan pengaturan.');
                }
            }

            mysqli_commit($conn);

            header("Location: settings.php?status=berhasil");
            exit;

        } catch (Throwable $error) {

            mysqli_rollback($conn);

            $pesan = $error->getMessage();
            $jenisPesan = 'error';
        }
    }
}

// Notifikasi
if (isset($_GET['status']) && $_GET['status'] === 'berhasil') {
    $pesan = 'Pengaturan berhasil disimpan.';
}

// Mengambil pengaturan dari database
$pengaturan = [];

$queryPengaturan = mysqli_query($conn, "
    SELECT setting_key, setting_value
    FROM settings
");

while ($row = mysqli_fetch_assoc($queryPengaturan)) {
    $pengaturan[$row['setting_key']] = $row['setting_value'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NORWIN POS | Pengaturan</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="app">

    <?php include 'sidebar.php'; ?>

    <main class="main">

        <?php include 'header.php'; ?>

        <!-- Notifikasi -->
        <?php if ($pesan !== ''): ?>

            <div class="notice <?= e($jenisPesan) ?>">
                <?= e($pesan) ?>
            </div>

        <?php endif; ?>

        <!-- Informasi Toko -->
        <div class="card">

            <h2 class="section-title">Informasi Toko</h2>

            <p class="card-label">
                Atur identitas toko yang menggunakan sistem NORWIN POS.
            </p>

            <form method="POST">

                <label for="store_name">Nama Toko</label>

                <input
                    type="text"
                    name="store_name"
                    id="store_name"
                    class="calc-input"
                    value="<?= e($pengaturan['store_name'] ?? '') ?>"
                    placeholder="Masukkan nama toko"
                    required
                >

                <label for="store_address">Alamat Toko</label>

                <textarea
                    name="store_address"
                    id="store_address"
                    class="calc-input"
                    rows="3"
                    placeholder="Masukkan alamat toko"
                ><?= e($pengaturan['store_address'] ?? '') ?></textarea>

                <label for="store_phone">Nomor Telepon</label>

                <input
                    type="text"
                    name="store_phone"
                    id="store_phone"
                    class="calc-input"
                    value="<?= e($pengaturan['store_phone'] ?? '') ?>"
                    placeholder="Contoh: 081234567890"
                >

                <label for="store_email">Email Toko</label>

                <input
                    type="email"
                    name="store_email"
                    id="store_email"
                    class="calc-input"
                    value="<?= e($pengaturan['store_email'] ?? '') ?>"
                    placeholder="Contoh: toko@email.com"
                >

                <label for="currency">Mata Uang</label>

                <select
                    name="currency"
                    id="currency"
                    class="calc-input"
                >
                    <option
                        value="IDR"
                        <?= ($pengaturan['currency'] ?? 'IDR') === 'IDR'
                            ? 'selected' : '' ?>
                    >
                        Rupiah (IDR)
                    </option>
                </select>

                <div class="form-actions">

                    <button
                        type="submit"
                        name="simpan_pengaturan"
                        class="btn btn-primary"
                    >
                        Simpan Pengaturan
                    </button>

                </div>

            </form>

        </div>

        <!-- Informasi Aplikasi -->
        <div class="card">

            <h2 class="section-title">Informasi Aplikasi</h2>

            <p class="card-label">
                Informasi teknis mengenai sistem NORWIN POS.
            </p>

            <div class="result-row">
                <span>Nama Aplikasi</span>
                <strong>NORWIN POS</strong>
            </div>

            <div class="result-row">
                <span>Versi Aplikasi</span>
                <strong>1.0.0</strong>
            </div>

            <div class="result-row">
                <span>Framework</span>
                <strong>PHP Native</strong>
            </div>

            <div class="result-row">
                <span>Database</span>
                <strong>MySQL</strong>
            </div>

            <div class="result-row">
                <span>Mata Uang Sistem</span>
                <strong>Rupiah (IDR)</strong>
            </div>

            <div class="result-row">
                <span>Tema Tampilan</span>
                <strong>Dark Elegant</strong>
            </div>

        </div>

        <?php include 'footer.php'; ?>

    </main>

</div>

</body>
</html>
