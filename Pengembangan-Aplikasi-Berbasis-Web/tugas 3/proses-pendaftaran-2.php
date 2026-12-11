<?php

require_once 'koneksi.php';

// Memeriksa metode pengiriman formulir
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['daftar'])) {
    http_response_code(405);
    exit("Akses tidak diizinkan!");
}

// Mengambil data dari formulir
$nama = trim($_POST['nama'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');
$jk = $_POST['jenis_kelamin'] ?? '';
$agama = $_POST['agama'] ?? '';
$sekolah = trim($_POST['sekolah_asal'] ?? '');

// Validasi data
if (
    $nama === '' ||
    $alamat === '' ||
    $jk === '' ||
    $agama === '' ||
    $sekolah === '' ||
    !in_array($jk, ['laki-laki', 'perempuan'], true) ||
    !in_array($agama, ['Islam', 'Kristen', 'Hindu', 'Budha', 'Atheis'], true) ||
    mb_strlen($nama) > 64 ||
    mb_strlen($alamat) > 255 ||
    mb_strlen($sekolah) > 64
) {
    header('Location: Form-daftar.php?status=gagal');
    exit;
}

// Membuat query SQL
$sql = "INSERT INTO calon_siswa
        (nama, alamat, jenis_kelamin, agama, sekolah_asal)
        VALUES (?, ?, ?, ?, ?)";

// Menyiapkan query
$stmt = mysqli_prepare($db, $sql);

if (!$stmt) {
    error_log("Prepare gagal: " . mysqli_error($db));
    die("Terjadi kesalahan saat menyiapkan query: " . mysqli_error($db));
}

// Menghubungkan parameter dengan data
mysqli_stmt_bind_param(
    $stmt,
    "sssss",
    $nama,
    $alamat,
    $jk,
    $agama,
    $sekolah
);

// Menjalankan query
if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);
    mysqli_close($db);

    header('Location: Form-daftar.php?status=sukses');
    exit;

} else {

    $error = mysqli_stmt_error($stmt);

    mysqli_stmt_close($stmt);
    mysqli_close($db);

    die("Gagal menyimpan data: " . htmlspecialchars($error));
}

?>