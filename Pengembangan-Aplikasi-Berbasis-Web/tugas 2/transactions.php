
<?php
require_once 'database.php';
require_once 'functions.php';

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Pencarian transaksi
$keyword = trim($_GET['cari'] ?? '');

if ($keyword !== '') {
    $search = "%" . $keyword . "%";

    $stmt = mysqli_prepare($conn, "
        SELECT *
        FROM transactions
        WHERE invoice_number LIKE ?
        ORDER BY created_at DESC
    ");

    mysqli_stmt_bind_param($stmt, "s", $search);
} else {
    $stmt = mysqli_prepare($conn, "
        SELECT *
        FROM transactions
        ORDER BY created_at DESC
    ");
}

mysqli_stmt_execute($stmt);
$transaksi = mysqli_stmt_get_result($stmt);

// Statistik transaksi
$queryStatistik = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(total_payment), 0) AS total_pendapatan,
        COALESCE(SUM(discount), 0) AS total_diskon
    FROM transactions
");

$statistik = mysqli_fetch_assoc($queryStatistik);

// Detail transaksi
$detail = null;
$dataDetail = [];
$invoiceDetail = '';

if (isset($_GET['detail'])) {
    $idDetail = (int) $_GET['detail'];

    $stmtDetail = mysqli_prepare($conn, "
        SELECT *
        FROM transactions
        WHERE id_transaction = ?
    ");

    mysqli_stmt_bind_param($stmtDetail, "i", $idDetail);
    mysqli_stmt_execute($stmtDetail);

    $detail = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmtDetail)
    );

    if ($detail) {
        $invoiceDetail = $detail['invoice_number'];

        $stmtBarang = mysqli_prepare($conn, "
            SELECT *
            FROM transaction_details
            WHERE transaction_id = ?
            ORDER BY id_detail ASC
        ");

        mysqli_stmt_bind_param($stmtBarang, "i", $idDetail);
        mysqli_stmt_execute($stmtBarang);

        $hasilBarang = mysqli_stmt_get_result($stmtBarang);

        while ($barang = mysqli_fetch_assoc($hasilBarang)) {
            $dataDetail[] = $barang;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NORWIN POS | Riwayat Transaksi</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="app">

    <?php include 'sidebar.php'; ?>

    <main class="main">

        <?php include 'header.php'; ?>

        <!-- Statistik Transaksi -->
        <div class="stats">

            <div class="card">
                <p class="card-label">Total Transaksi</p>
                <div class="card-value">
                    <?= number_format($statistik['total_transaksi'], 0, ',', '.') ?>
                </div>
            </div>

            <div class="card">
                <p class="card-label">Total Pendapatan</p>
                <div class="card-value accent">
                    <?= formatRupiah($statistik['total_pendapatan']) ?>
                </div>
            </div>

            <div class="card">
                <p class="card-label">Total Diskon</p>
                <div class="card-value">
                    <?= formatRupiah($statistik['total_diskon']) ?>
                </div>
            </div>

        </div>

        <!-- Detail Transaksi -->
        <?php if ($detail): ?>

            <div class="card table-card">

                <div class="table-header">
                    <div>
                        <h2 class="section-title">Detail Transaksi</h2>
                        <p class="card-label">
                            Invoice: <?= e($invoiceDetail) ?>
                        </p>
                    </div>

                    <a href="transactions.php" class="btn btn-secondary">
                        Kembali
                    </a>
                </div>

                <div class="result-row">
                    <span>Tanggal Transaksi</span>
                    <strong>
                        <?= date('d-m-Y H:i', strtotime($detail['created_at'])) ?>
                    </strong>
                </div>

                <div class="result-row">
                    <span>Metode Pembayaran</span>
                    <strong><?= e($detail['payment_method']) ?></strong>
                </div>

                <div class="table-wrapper">
                    <table class="data-table">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Produk</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($dataDetail as $index => $barang): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= e($barang['product_name']) ?></td>
                                    <td><?= formatRupiah($barang['price']) ?></td>
                                    <td><?= $barang['quantity'] ?></td>
                                    <td><?= formatRupiah($barang['subtotal']) ?></td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($dataDetail)): ?>
                                <tr>
                                    <td colspan="5" class="empty-state">
                                        Detail produk tidak ditemukan.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>

                    </table>
                </div>

                <div class="payment-summary">

                    <div class="result-row">
                        <span>Subtotal</span>
                        <strong>
                            <?= formatRupiah($detail['subtotal']) ?>
                        </strong>
                    </div>

                    <div class="result-row">
                        <span>Diskon</span>
                        <strong class="discount-badge">
                            <?= formatRupiah($detail['discount']) ?>
                        </strong>
                    </div>

                    <div class="result-row total">
                        <span>Total Pembayaran</span>
                        <strong>
                            <?= formatRupiah($detail['total_payment']) ?>
                        </strong>
                    </div>

                    <div class="result-row">
                        <span>Nominal Dibayar</span>
                        <strong>
                            <?= formatRupiah($detail['payment_amount']) ?>
                        </strong>
                    </div>

                    <div class="result-row">
                        <span>Kembalian</span>
                        <strong>
                            <?= formatRupiah($detail['change_amount']) ?>
                        </strong>
                    </div>

                </div>

                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="window.print()"
                >
                    Cetak Detail
                </button>

            </div>

        <?php elseif (isset($_GET['detail'])): ?>

            <div class="card">
                <p>Transaksi tidak ditemukan.</p>

                <a href="transactions.php" class="btn btn-secondary">
                    Kembali
                </a>
            </div>

        <?php endif; ?>

        <!-- Daftar Transaksi -->
        <div class="card table-card">

            <div class="table-header">
                <div>
                    <h2 class="section-title">Daftar Transaksi</h2>
                    <p class="card-label">
                        Seluruh transaksi yang tersimpan dalam sistem.
                    </p>
                </div>

                <form method="GET" class="search-form">
                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari nomor invoice..."
                        value="<?= e($keyword) ?>"
                    >

                    <button type="submit" class="btn btn-primary">
                        Cari
                    </button>
                </form>
            </div>

            <div class="table-wrapper">

                <table class="data-table">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nomor Invoice</th>
                            <th>Tanggal</th>
                            <th>Metode</th>
                            <th>Total Pembayaran</th>
                            <th>Aksi</th>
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
                                        <strong>
                                            <?= formatRupiah($row['total_payment']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <a
                                            href="transactions.php?detail=<?= $row['id_transaction'] ?>"
                                            class="btn btn-secondary"
                                        >
                                            Detail
                                        </a>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="empty-state">
                                    Belum ada transaksi yang ditemukan.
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
