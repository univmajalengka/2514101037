
<?php

session_start();

require_once 'database.php';
require_once 'functions.php';


// ==========================================
// INISIALISASI KERANJANG
// ==========================================

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$pesan = '';
$jenisPesan = 'error';


// ==========================================
// KEAMANAN OUTPUT
// ==========================================

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}


// ==========================================
// FUNGSI AMBIL PRODUK
// ==========================================

function ambilProduk($conn, $id) {

    $stmt = mysqli_prepare($conn, "
        SELECT id_product, product_name, sku, price, stock
        FROM products
        WHERE id_product = ? AND is_active = 1
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}


// ==========================================
// TAMBAHKAN PRODUK KE KERANJANG
// ==========================================

if (isset($_POST['tambah_keranjang'])) {

    $id = (int) $_POST['product_id'];
    $jumlah = max(1, (int) $_POST['quantity']);

    $produk = ambilProduk($conn, $id);

    if (!$produk) {

        $pesan = 'Produk tidak ditemukan.';

    } elseif ($jumlah > $produk['stock']) {

        $pesan = 'Jumlah melebihi stok yang tersedia.';

    } else {

        $jumlahLama = $_SESSION['cart'][$id] ?? 0;
        $jumlahBaru = $jumlahLama + $jumlah;

        if ($jumlahBaru > $produk['stock']) {

            $pesan = 'Jumlah produk di keranjang melebihi stok.';

        } else {

            $_SESSION['cart'][$id] = $jumlahBaru;

            header("Location: cashier.php?status=ditambahkan");
            exit;

        }
    }
}


// ==========================================
// PERBARUI JUMLAH PRODUK
// ==========================================

if (isset($_POST['update_keranjang'])) {

    $id = (int) $_POST['product_id'];
    $jumlah = (int) $_POST['quantity'];

    $produk = ambilProduk($conn, $id);

    if (!$produk) {

        unset($_SESSION['cart'][$id]);

        $pesan = 'Produk sudah tidak tersedia.';

    } elseif ($jumlah <= 0) {

        unset($_SESSION['cart'][$id]);

    } elseif ($jumlah > $produk['stock']) {

        $pesan = 'Jumlah melebihi stok yang tersedia.';

    } else {

        $_SESSION['cart'][$id] = $jumlah;

    }
}


// ==========================================
// HAPUS PRODUK DARI KERANJANG
// ==========================================

if (isset($_POST['hapus_keranjang'])) {

    $id = (int) $_POST['product_id'];

    unset($_SESSION['cart'][$id]);

}


// ==========================================
// KOSONGKAN KERANJANG
// ==========================================

if (isset($_POST['kosongkan_keranjang'])) {

    $_SESSION['cart'] = [];

}


// ==========================================
// PROSES CHECKOUT
// ==========================================

if (isset($_POST['checkout'])) {

    if (empty($_SESSION['cart'])) {

        $pesan = 'Keranjang masih kosong.';

    } else {

        $metode = $_POST['payment_method'] ?? 'Cash';
        $pembayaran = (float) ($_POST['payment_amount'] ?? 0);

        if (!in_array($metode, ['Cash', 'QRIS', 'Transfer'], true)) {

            $pesan = 'Metode pembayaran tidak valid.';

        } else {

            mysqli_begin_transaction($conn);

            try {

                $subtotal = 0;
                $detailTransaksi = [];


                // Ambil ulang harga dan stok dari database
                foreach ($_SESSION['cart'] as $id => $jumlah) {

                    $stmt = mysqli_prepare($conn, "
                        SELECT id_product, product_name, price, stock
                        FROM products
                        WHERE id_product = ? AND is_active = 1
                        FOR UPDATE
                    ");

                    mysqli_stmt_bind_param($stmt, "i", $id);
                    mysqli_stmt_execute($stmt);

                    $produk = mysqli_fetch_assoc(
                        mysqli_stmt_get_result($stmt)
                    );


                    if (!$produk) {

                        throw new Exception(
                            'Ada produk yang sudah tidak tersedia.'
                        );

                    }


                    if ($jumlah <= 0 || $jumlah > $produk['stock']) {

                        throw new Exception(
                            'Stok produk ' . $produk['product_name'] .
                            ' tidak mencukupi.'
                        );

                    }


                    $harga = (float) $produk['price'];
                    $totalItem = $harga * $jumlah;

                    $subtotal += $totalItem;


                    $detailTransaksi[] = [
                        'id' => $id,
                        'nama' => $produk['product_name'],
                        'harga' => $harga,
                        'jumlah' => $jumlah,
                        'subtotal' => $totalItem
                    ];

                }


                // Hitung diskon
                $diskon = hitungDiskon($subtotal);
                $totalBayar = $subtotal - $diskon;


                if ($pembayaran < $totalBayar) {

                    throw new Exception(
                        'Nominal pembayaran kurang dari total tagihan.'
                    );

                }


                $kembalian = $pembayaran - $totalBayar;


                // Buat nomor invoice unik
                $invoice = 'NRW-' . date('YmdHis') .
                    '-' . random_int(100, 999);


                // Simpan transaksi utama
                $stmt = mysqli_prepare($conn, "
                    INSERT INTO transactions
                    (
                        invoice_number,
                        subtotal,
                        discount,
                        total_payment,
                        payment_amount,
                        change_amount,
                        payment_method
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");

                mysqli_stmt_bind_param(
                    $stmt,
                    "sddddds",
                    $invoice,
                    $subtotal,
                    $diskon,
                    $totalBayar,
                    $pembayaran,
                    $kembalian,
                    $metode
                );


                if (!mysqli_stmt_execute($stmt)) {

                    throw new Exception('Gagal menyimpan transaksi.');

                }


                $idTransaksi = mysqli_insert_id($conn);


                // Simpan detail transaksi dan kurangi stok
                foreach ($detailTransaksi as $item) {

                    $stmtDetail = mysqli_prepare($conn, "
                        INSERT INTO transaction_details
                        (
                            transaction_id,
                            product_id,
                            product_name,
                            price,
                            quantity,
                            subtotal
                        )
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");

                    mysqli_stmt_bind_param(
                        $stmtDetail,
                        "iisdid",
                        $idTransaksi,
                        $item['id'],
                        $item['nama'],
                        $item['harga'],
                        $item['jumlah'],
                        $item['subtotal']
                    );


                    if (!mysqli_stmt_execute($stmtDetail)) {

                        throw new Exception(
                            'Gagal menyimpan detail transaksi.'
                        );

                    }


                    // Kurangi stok produk
                    $stmtStok = mysqli_prepare($conn, "
                        UPDATE products
                        SET stock = stock - ?
                        WHERE id_product = ?
                    ");

                    mysqli_stmt_bind_param(
                        $stmtStok,
                        "ii",
                        $item['jumlah'],
                        $item['id']
                    );


                    if (!mysqli_stmt_execute($stmtStok)) {

                        throw new Exception('Gagal memperbarui stok.');

                    }

                }


                // Simpan seluruh perubahan
                mysqli_commit($conn);

                $_SESSION['cart'] = [];


                header(
                    "Location: cashier.php?status=berhasil&invoice=" .
                    urlencode($invoice)
                );

                exit;


            } catch (Throwable $e) {

                mysqli_rollback($conn);

                $pesan = $e->getMessage();

            }

        }

    }

}


// ==========================================
// NOTIFIKASI
// ==========================================

if (isset($_GET['status'])) {

    if ($_GET['status'] === 'ditambahkan') {

        $pesan = 'Produk berhasil ditambahkan ke keranjang.';
        $jenisPesan = 'success';

    } elseif ($_GET['status'] === 'berhasil') {

        $pesan = 'Transaksi berhasil disimpan. Invoice: ' .
            ($_GET['invoice'] ?? '');

        $jenisPesan = 'success';

    }

}


// ==========================================
// AMBIL DAFTAR PRODUK AKTIF
// ==========================================

$queryProduk = mysqli_query($conn, "
    SELECT id_product, product_name, sku, price, stock
    FROM products
    WHERE is_active = 1 AND stock > 0
    ORDER BY product_name ASC
");


// ==========================================
// AMBIL ISI KERANJANG
// ==========================================

$keranjang = [];
$subtotal = 0;
$totalItem = 0;


foreach ($_SESSION['cart'] as $id => $jumlah) {

    $produk = ambilProduk($conn, $id);

    if (!$produk) {

        unset($_SESSION['cart'][$id]);
        continue;

    }


    $harga = (float) $produk['price'];
    $jumlah = (int) $jumlah;
    $total = $harga * $jumlah;

    $produk['quantity'] = $jumlah;
    $produk['total'] = $total;

    $keranjang[] = $produk;

    $subtotal += $total;
    $totalItem += $jumlah;

}


$diskon = hitungDiskon($subtotal);
$totalBayar = $subtotal - $diskon;

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>NORWIN POS | Kasir</title>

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


        <!-- NOTIFIKASI -->
        <?php if ($pesan !== ''): ?>

            <div class="notice <?= e($jenisPesan) ?>">
                <?= e($pesan) ?>
            </div>

        <?php endif; ?>


        <!-- PILIH PRODUK DAN RINGKASAN -->
        <div class="content-grid">


            <!-- TAMBAH PRODUK -->
            <div class="card">

                <h2 class="section-title">
                    Tambah Produk
                </h2>

                <p class="card-label">
                    Pilih produk dan masukkan jumlah pembelian.
                </p>


                <form method="POST" action="cashier.php">

                    <label for="product_id">
                        Produk
                    </label>

                    <select
                        name="product_id"
                        id="product_id"
                        class="calc-input"
                        required
                    >

                        <option value="">
                            Pilih produk...
                        </option>

                        <?php while ($produk = mysqli_fetch_assoc($queryProduk)): ?>

                            <option value="<?= e($produk['id_product']) ?>">

                                <?= e($produk['product_name']) ?>
                                — <?= formatRupiah($produk['price']) ?>
                                (Stok: <?= e($produk['stock']) ?>)

                            </option>

                        <?php endwhile; ?>

                    </select>


                    <label for="quantity">
                        Jumlah
                    </label>

                    <input
                        type="number"
                        name="quantity"
                        id="quantity"
                        class="calc-input"
                        value="1"
                        min="1"
                        required
                    >


                    <button
                        type="submit"
                        name="tambah_keranjang"
                        class="btn btn-primary"
                    >
                        Tambahkan ke Keranjang
                    </button>

                </form>

            </div>


            <!-- RINGKASAN PESANAN -->
            <div class="card">

                <h2 class="section-title">
                    Ringkasan Pesanan
                </h2>


                <div class="result-row">

                    <span>Jenis Produk</span>

                    <strong>
                        <?= count($keranjang) ?>
                    </strong>

                </div>


                <div class="result-row">

                    <span>Total Barang</span>

                    <strong>
                        <?= $totalItem ?>
                    </strong>

                </div>


                <div class="result-row">

                    <span>Subtotal</span>

                    <strong>
                        <?= formatRupiah($subtotal) ?>
                    </strong>

                </div>


                <div class="result-row">

                    <span>Diskon</span>

                    <strong class="discount-badge">
                        <?= formatRupiah($diskon) ?>
                    </strong>

                </div>


                <div class="result-row total">

                    <span>Total Pembayaran</span>

                    <strong>
                        <?= formatRupiah($totalBayar) ?>
                    </strong>

                </div>

            </div>

        </div>


        <!-- KERANJANG BELANJA -->
        <div class="card table-card">

            <div class="table-header">

                <div>

                    <h2 class="section-title">
                        Keranjang Belanja
                    </h2>

                    <p class="card-label">
                        Daftar produk yang akan dibeli.
                    </p>

                </div>


                <?php if (!empty($keranjang)): ?>

                    <form
                        method="POST"
                        action="cashier.php"
                        onsubmit="return confirm('Kosongkan seluruh keranjang?')"
                    >

                        <button
                            type="submit"
                            name="kosongkan_keranjang"
                            class="btn btn-danger"
                        >
                            Kosongkan Keranjang
                        </button>

                    </form>

                <?php endif; ?>

            </div>


            <!-- TABEL KERANJANG -->
            <div class="table-wrapper">

                <table class="data-table">

                    <thead>

                        <tr>

                            <th>No.</th>
                            <th>Produk</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                            <th>Aksi</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if (!empty($keranjang)): ?>

                            <?php foreach ($keranjang as $index => $item): ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>


                                    <td>

                                        <strong>
                                            <?= e($item['product_name']) ?>
                                        </strong>

                                        <br>

                                        <small>
                                            <?= e($item['sku']) ?>
                                        </small>

                                    </td>


                                    <td>
                                        <?= formatRupiah($item['price']) ?>
                                    </td>


                                    <!-- UPDATE JUMLAH -->
                                    <td>

                                        <form
                                            method="POST"
                                            action="cashier.php"
                                            class="action-buttons"
                                        >

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?= e($item['id_product']) ?>"
                                            >

                                            <input
                                                type="number"
                                                name="quantity"
                                                value="<?= e($item['quantity']) ?>"
                                                min="0"
                                                max="<?= e($item['stock']) ?>"
                                                style="width:75px;"
                                                required
                                            >

                                            <button
                                                type="submit"
                                                name="update_keranjang"
                                                class="btn btn-secondary"
                                            >
                                                Update
                                            </button>

                                        </form>

                                    </td>


                                    <td>

                                        <strong>
                                            <?= formatRupiah($item['total']) ?>
                                        </strong>

                                    </td>


                                    <!-- HAPUS PRODUK -->
                                    <td>

                                        <form
                                            method="POST"
                                            action="cashier.php"
                                        >

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?= e($item['id_product']) ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="hapus_keranjang"
                                                class="btn btn-danger"
                                            >
                                                Hapus
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>


                        <?php else: ?>

                            <tr>

                                <td colspan="6" class="empty-state">
                                    Keranjang masih kosong.
                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>


        <!-- PEMBAYARAN -->
        <div class="card">

            <h2 class="section-title">
                Pembayaran
            </h2>

            <p class="card-label">
                Masukkan nominal pembayaran dan pilih metode pembayaran.
            </p>


            <form method="POST" action="cashier.php" id="formCheckout">

                <label for="payment_method">
                    Metode Pembayaran
                </label>

                <select
                    name="payment_method"
                    id="payment_method"
                    class="calc-input"
                    required
                >

                    <option value="Cash">Cash</option>
                    <option value="QRIS">QRIS</option>
                    <option value="Transfer">Transfer</option>

                </select>


                <label for="payment_amount">
                    Nominal Pembayaran (Rp)
                </label>

                <input
                    type="number"
                    name="payment_amount"
                    id="payment_amount"
                    class="calc-input"
                    min="<?= $totalBayar ?>"
                    step="1"
                    value="<?= $totalBayar ?>"
                    required
                >


                <div class="result-row total">

                    <span>Total Tagihan</span>

                    <strong>
                        <?= formatRupiah($totalBayar) ?>
                    </strong>

                </div>


                <button
                    type="submit"
                    name="checkout"
                    class="btn btn-primary"
                    <?= empty($keranjang) ? 'disabled' : '' ?>
                    onclick="return confirm('Proses transaksi ini?')"
                >
                    Proses Pembayaran
                </button>

            </form>

        </div>


        <!-- FOOTER -->
        <?php include 'footer.php'; ?>

    </main>

</div>

</body>
</html>
