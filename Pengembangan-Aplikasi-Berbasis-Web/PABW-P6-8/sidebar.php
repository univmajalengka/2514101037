
<?php

$currentPage = basename($_SERVER['PHP_SELF']);

$menuGroups = [
    [
        'label' => 'MENU UTAMA',
        'items' => [
            ['title' => 'Dashboard', 'file' => 'index.php', 'icon' => '◫'],
            ['title' => 'Produk', 'file' => 'products.php', 'icon' => '▦'],
            ['title' => 'Kategori', 'file' => 'categories.php', 'icon' => '◈'],
        ]
    ],
    [
        'label' => 'TRANSAKSI',
        'items' => [
            ['title' => 'Kasir', 'file' => 'cashier.php', 'icon' => '▣'],
            ['title' => 'Riwayat Transaksi', 'file' => 'transactions.php', 'icon' => '↻'],
        ]
    ],
    [
        'label' => 'LAINNYA',
        'items' => [
            ['title' => 'Laporan', 'file' => 'reports.php', 'icon' => '▤'],
            ['title' => 'Pengaturan', 'file' => 'settings.php', 'icon' => '⚙'],
        ]
    ]
];

?>

<aside class="sidebar">

    <div class="logo">
        <div class="logo-mark">N</div>

        <div class="logo-text">
            NORWIN
            <span>POINT OF SALE</span>
        </div>
    </div>

    <div class="sidebar-divider"></div>

    <nav class="sidebar-navigation">

        <?php foreach ($menuGroups as $group): ?>

            <div class="menu-group">

                <p class="menu-label">
                    <?= htmlspecialchars($group['label']) ?>
                </p>

                <?php foreach ($group['items'] as $item): ?>

                    <?php
                    $active = ($currentPage === $item['file']);
                    ?>

                    <a
                        href="<?= htmlspecialchars($item['file']) ?>"
                        class="nav-link <?= $active ? 'active' : '' ?>"
                        <?= $active ? 'aria-current="page"' : '' ?>
                    >

                        <span class="nav-icon">
                            <?= htmlspecialchars($item['icon']) ?>
                        </span>

                        <span class="nav-text">
                            <?= htmlspecialchars($item['title']) ?>
                        </span>

                        <?php if ($active): ?>
                            <span class="active-indicator"></span>
                        <?php endif; ?>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php endforeach; ?>

    </nav>

    <div class="sidebar-bottom">

        <div class="sidebar-status">
            <span class="status-dot"></span>
            System Online
        </div>

        <div class="sidebar-version">
            NORWIN POS <span>v1.0.0</span>
        </div>

    </div>

</aside>
