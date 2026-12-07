
<?php
require_once 'database.php';
require_once 'functions.php';

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Periode laporan default: awal bulan sampai hari ini
$tanggalAwal = $_GET['tanggal_awal'] ?? date('Y-m-01');
$tanggalAkhir = $_GET['tanggal_akhir'] ?? date('Y-m-d');

// Validasi tanggal
$formatTanggal = '/^\d{4}-\d{2}-\d{2}$/';

if (
    !preg_match($formatTanggal, $tanggalAwal) ||
    !preg_match($formatTanggal, $tanggalAkhir) ||
    !strtotime($tanggalAwal) ||
    !strtotime($tanggalAkhir) ||
    $tanggalAwal > $tanggalAkhir
) {
    $tanggalAwal = date('Y-m-01');
    $tanggalAkhir = date('Y-m-d');
}

$batasAkhir = date(
    'Y-m-d',
    strtotime($tanggalAkhir . ' +1 day')
);

// Statistik laporan
$stmtStatistik = mysqli_prepare($conn, "
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(t.subtotal), 0) AS total_subtotal,
        COALESCE(SUM(t.discount), 0) AS total_diskon,
        COALESCE(SUM(t.total_payment), 0) AS total_pendapatan
    FROM transactions t
    WHERE t.created_at >= ?
    AND t.created_at < ?
");

mysqli_stmt_bind_param(
    $stmtStatistik,
    "ss",
    $tanggalAwal,
    $batasAkhir
);

mysqli_stmt_execute($stmtStatistik);

$statistik = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmtStatistik)
);

// Total barang terjual
$stmtBarang = mysqli_prepare($conn, "
    SELECT COALESCE(SUM(td.quantity), 0) AS total_barang
    FROM transaction_details td
    INNER JOIN transactions t
        ON td.transaction_id = t.id_transaction
    WHERE t.created_at >= ?
    AND t.created_at < ?
");

mysqli_stmt_bind_param(
    $stmtBarang,
    "ss",
    $tanggalAwal,
    $batasAkhir
);

mysqli_stmt_execute($stmtBarang);

$dataBarang = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmtBarang)
);

// Daftar transaksi berdasarkan periode
$stmtTransaksi = mysqli_prepare($conn, "
    SELECT *
    FROM transactions
    WHERE created_at >= ?
    AND created_at < ?
    ORDER BY created_at DESC
");

mysqli_stmt_bind_param(
    $stmtTransaksi,
    "ss",
    $tanggalAwal,
    $batasAkhir
);

mysqli_stmt_execute($stmtTransaksi);

$transaksi = mysqli_stmt_get_result($stmtTransaksi);

// Produk terlaris
$stmtTerlaris = mysqli_prepare($conn, "
    SELECT
        td.product_name,
        SUM(td.quantity) AS total_terjual,
        SUM(td.subtotal) AS total_penjualan
    FROM transaction_details td
    INNER JOIN transactions t
        ON td.transaction_id = t.id_transaction
    WHERE t.created_at >= ?
    AND t.created_at < ?
    GROUP BY td.product_name
    ORDER BY total_terjual DESC
    LIMIT 5
");

mysqli_stmt_bind_param(
    $stmtTerlaris,
    "ss",
    $tanggalAwal,
    $batasAkhir
);

mysqli_stmt_execute($stmtTerlaris);

$produkTerlaris = mysqli_stmt_get_result($stmtTerlaris);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NORWIN POS | Laporan</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="app">

    <?php include 'sidebar.php'; ?>

    <main class="main">

        <?php include 'header.php'; ?>

        <!-- Filter Periode -->
        <div class="card">

            <h2 class="section-title">Filter Periode Laporan</h2>

            <p class="card-label">
                Pilih rentang tanggal untuk melihat laporan penjualan.
            </p>

            <form method="GET" class="search-form">

                <div>
                    <label for="tanggal_awal">Tanggal Awal</label>
                    <input
                        type="date"
                        name="tanggal_awal"
                        id="tanggal_awal"
                        value="<?= e($tanggalAwal) ?>"
                        required
                    >
                </div>

                <div>
                    <label for="tanggal_akhir">Tanggal Akhir</label>
                    <input
                        type="date"
                        name="tanggal_akhir"
                        id="tanggal_akhir"
                        value="<?= e($tanggalAkhir) ?>"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    Terapkan Filter
                </button>

            </form>

        </div>

        <!-- Statistik -->
        <div class="stats">

            <div class="card">
                <p class="card-label">Total Pendapatan</p>
                <div class="card-value accent">
                    <?= formatRupiah($statistik['total_pendapatan']) ?>
                </div>
            </div>

            <div class="card">
                <p class="card-label">Total Transaksi</p>
                <div class="card-value">
                    <?= number_format($statistik['total_transaksi'], 0, ',', '.') ?>
                </div>
            </div>

            <div class="card">
                <p class="card-label">Total Diskon</p>
                <div class="card-value">
                    <?= formatRupiah($statistik['total_diskon']) ?>
                </div>
            </div>

            <div class="card">
                <p class="card-label">Barang Terjual</p>
                <div class="card-value">
                    <?= number_format($dataBarang['total_barang'], 0, ',', '.') ?>
                </div>
            </div>

        </div>

        <!-- Produk Terlaris -->
        <div class="card table-card">

            <h2 class="section-title">Produk Terlaris</h2>

            <p class="card-label">
                Lima produk dengan jumlah penjualan tertinggi pada periode ini.
            </p>

            <div class="table-wrapper">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Produk</th>
                            <th>Jumlah Terjual</th>
                            <th>Total Penjualan</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($produkTerlaris) > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($produk = mysqli_fetch_assoc($produkTerlaris)): ?>

                                <tr>
                                    <td><?= $no++ ?></td>

                                    <td>
                                        <strong>
                                            <?= e($produk['product_name']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= number_format($produk['total_terjual'], 0, ',', '.') ?>
                                        unit
                                    </td>

                                    <td>
                                        <?= formatRupiah($produk['total_penjualan']) ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" class="empty-state">
                                    Belum ada data penjualan pada periode ini.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>
        </div>

        <!-- Rincian Penjualan -->
        <div class="card table-card">

            <div class="table-header">

                <div>
                    <h2 class="section-title">Rincian Penjualan</h2>

                    <p class="card-label">
                        Periode:
                        <?= date('d-m-Y', strtotime($tanggalAwal)) ?>
                        sampai
                        <?= date('d-m-Y', strtotime($tanggalAkhir)) ?>
                    </p>
                </div>

                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="window.print()"
                >
                    Cetak Laporan
                </button>

            </div>

            <div class="table-wrapper">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nomor Invoice</th>
                            <th>Tanggal</th>
                            <th>Metode Pembayaran</th>
                            <th>Subtotal</th>
                            <th>Diskon</th>
                            <th>Total Pembayaran</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($transaksi) > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($row = mysqli_fetch_assoc($transaksi)): ?>

                                <tr>
                                    <td><?= $no++ ?></td>

                                    <td>
                                        <strong>
                                            <?= e($row['invoice_number']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= date('d-m-Y H:i', strtotime($row['created_at'])) ?>
                                    </td>

                                    <td>
                                        <?= e($row['payment_method']) ?>
                                    </td>

                                    <td>
                                        <?= formatRupiah($row['subtotal']) ?>
                                    </td>

                                    <td>
                                        <?= formatRupiah($row['discount']) ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= formatRupiah($row['total_payment']) ?>
                                        </strong>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="empty-state">
                                    Tidak ada transaksi pada periode ini.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>
        </div>

        <?php include 'footer.php'; ?>

    </main>

</div>

</body>
</html>
