<?php

$server = "localhost";
$user = "root";
$password = "";
$nama_database = "pendaftaran_siswa";

// Membuat koneksi ke database
$db = mysqli_connect(
    $server,
    $user,
    $password,
    $nama_database
);

// Memeriksa koneksi
if (!$db) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Mengatur karakter database
mysqli_set_charset($db, "utf8mb4");

?>