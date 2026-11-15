
<?php

$currentPage = basename($_SERVER['PHP_SELF']);

$pageInfo = [
    'index.php' => [
        'title' => 'Dashboard',
        'description' => 'Selamat datang kembali di NORWIN POS.'
    ],
    'products.php' => [
        'title' => 'Manajemen Produk',
        'description' => 'Kelola seluruh produk yang tersedia di toko.'
    ],
    'categories.php' => [
        'title' => 'Kategori Produk',
        'description' => 'Atur dan kelola kategori produk toko.'
    ],
    'cashier.php' => [
        'title' => 'Kasir',
        'description' => 'Kelola keranjang dan proses transaksi penjualan.'
    ],
    'transactions.php' => [
        'title' => 'Riwayat Transaksi',
        'description' => 'Lihat dan telusuri seluruh transaksi penjualan.'
    ],
    'reports.php' => [
        'title' => 'Laporan Penjualan',
        'description' => 'Pantau performa dan ringkasan penjualan toko.'
    ],
    'settings.php' => [
        'title' => 'Pengaturan',
        'description' => 'Kelola informasi dan konfigurasi toko.'
    ]
];

$currentInfo = $pageInfo[$currentPage] ?? [
    'title' => 'NORWIN POS',
    'description' => 'Sistem Point of Sale'
];

?>

<header class="topbar">

    <div class="topbar-heading">
        <span class="topbar-greeting">NORWIN POS / OVERVIEW</span>

        <h1>
            <?= htmlspecialchars($currentInfo['title']) ?>
        </h1>

        <p>
            <?= htmlspecialchars($currentInfo['description']) ?>
        </p>
    </div>

    <div class="topbar-right">

        <div class="date-card">
            <span class="date-icon">◷</span>

            <div class="date-info">
                <strong><?= date('d F Y') ?></strong>
                <span><?= date('l') ?></span>
            </div>
        </div>

    </div>

</header>
