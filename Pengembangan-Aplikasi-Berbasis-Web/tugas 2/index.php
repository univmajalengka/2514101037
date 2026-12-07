
<?php
require_once 'database.php';
require_once 'functions.php';

// Mengambil total pendapatan
$queryPendapatan = mysqli_query($conn, "
    SELECT COALESCE(SUM(total_payment), 0) AS total
    FROM transactions
");
$dataPendapatan = mysqli_fetch_assoc($queryPendapatan);
$totalPendapatan = $dataPendapatan['total'];

// Menghitung jumlah transaksi
$queryTransaksi = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM transactions
");
$dataTransaksi = mysqli_fetch_assoc($queryTransaksi);
$totalTransaksi = $dataTransaksi['total'];

// Menghitung jumlah produk aktif
$queryProduk = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM products
    WHERE is_active = 1
");
$dataProduk = mysqli_fetch_assoc($queryProduk);
$totalProduk = $dataProduk['total'];

// Menghitung total diskon
$queryDiskon = mysqli_query($conn, "
    SELECT COALESCE(SUM(discount), 0) AS total
    FROM transactions
");
$dataDiskon = mysqli_fetch_assoc($queryDiskon);
$totalDiskon = $dataDiskon['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>NORWIN POS | Dashboard</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="app">

    <!-- SIDEBAR -->
    <?php include 'sidebar.php'; ?>

    <!-- MAIN CONTENT -->
    <main class="main">

        <!-- HEADER -->
        <?php include 'header.php'; ?>

        <!-- STATISTIK -->
        <div class="stats">

            <div class="card">
                <p class="card-label">Total Pendapatan</p>
                <div class="card-value accent">
                    <?= formatRupiah($totalPendapatan) ?>
                </div>
            </div>

            <div class="card">
                <p class="card-label">Total Transaksi</p>
                <div class="card-value">
                    <?= number_format($totalTransaksi, 0, ',', '.') ?>
                </div>
            </div>

            <div class="card">
                <p class="card-label">Total Produk</p>
                <div class="card-value">
                    <?= number_format($totalProduk, 0, ',', '.') ?>
                </div>
            </div>

            <div class="card">
                <p class="card-label">Total Diskon</p>
                <div class="card-value">
                    <?= formatRupiah($totalDiskon) ?>
                </div>
            </div>

        </div>

        <!-- KONTEN DASHBOARD -->
        <div class="content-grid">

            <!-- KALKULATOR DISKON -->
            <div class="card">

                <h2 class="section-title">Kalkulator Diskon</h2>

                <p class="card-label">
                    Masukkan nominal belanja untuk menghitung diskon otomatis.
                </p>

                <label for="nominal">Total Belanja (Rp)</label>

                <input
                    type="number"
                    id="nominal"
                    class="calc-input"
                    placeholder="Contoh: 150000"
                    min="0"
                    step="1"
                >

                <div class="result-row">
                    <span>Persentase Diskon</span>
                    <strong id="persentase">0%</strong>
                </div>

                <div class="result-row">
                    <span>Potongan Harga</span>
                    <strong class="discount-badge" id="potongan">
                        Rp 0
                    </strong>
                </div>

                <div class="result-row total">
                    <span>Total Pembayaran</span>
                    <strong id="totalBayar">Rp 0</strong>
                </div>

            </div>

            <!-- KETENTUAN DISKON -->
            <div class="card">

                <h2 class="section-title">Ketentuan Diskon</h2>

                <div class="result-row">
                    <span>Di bawah Rp50.000</span>
                    <strong>0%</strong>
                </div>

                <div class="result-row">
                    <span>Rp50.000 – Rp99.999</span>
                    <strong>5%</strong>
                </div>

                <div class="result-row">
                    <span>Rp100.000 ke atas</span>
                    <strong>10%</strong>
                </div>

            </div>

        </div>

        <!-- FOOTER -->
        <?php include 'footer.php'; ?>

    </main>

</div>

<script src="script.js"></script>

</body>
</html>
