<?php

require_once __DIR__ . '/koneksi.php';

// Memeriksa apakah formulir dikirim menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['daftar'])) {
    http_response_code(405);
    exit('Akses tidak diizinkan. Silakan isi formulir pendaftaran.');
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

// Menyiapkan prepared statement
$stmt = mysqli_prepare($db, $sql);

if ($stmt === false) {
    error_log('Prepare statement gagal: ' . mysqli_error($db));
    header('Location: Form-daftar.php?status=gagal');
    exit;
}

// Menghubungkan parameter dengan data
mysqli_stmt_bind_param(
    $stmt,
    'sssss',
    $nama,
    $alamat,
    $jk,
    $agama,
    $sekolah
);

// Menjalankan query
$berhasil = mysqli_stmt_execute($stmt);

// Menutup statement dan koneksi
mysqli_stmt_close($stmt);
mysqli_close($db);

// Memeriksa hasil penyimpanan
if ($berhasil) {
    header('Location: Form-daftar.php?status=sukses');
} else {
    header('Location: Form-daftar.php?status=gagal');
}

exit;

?>