
<?php

require_once 'database.php';
require_once 'functions.php';

// Fungsi keamanan output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = '';
$error = '';


// ==========================================
// TAMBAH PRODUK
// ==========================================

if (isset($_POST['add_product'])) {

    $category = (int) $_POST['category_id'];
    $name = trim($_POST['product_name']);
    $sku = trim($_POST['sku']);
    $price = (float) $_POST['price'];
    $stock = (int) $_POST['stock'];
    $description = trim($_POST['description']);

    if ($name === '' || $category <= 0 || $price <= 0 || $stock < 0) {

        $error = 'Mohon isi data produk dengan benar.';

    } else {

        $stmt = mysqli_prepare($conn, "
            INSERT INTO products
            (category_id, product_name, sku, price, stock, description)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "issdis",
            $category,
            $name,
            $sku,
            $price,
            $stock,
            $description
        );

        if (mysqli_stmt_execute($stmt)) {

            header("Location: products.php?status=added");
            exit;

        } else {

            $error = 'Gagal menambahkan produk. Periksa SKU agar tidak duplikat.';

        }
    }
}


// ==========================================
// EDIT PRODUK
// ==========================================

if (isset($_POST['update_product'])) {

    $id = (int) $_POST['id_product'];
    $category = (int) $_POST['category_id'];
    $name = trim($_POST['product_name']);
    $sku = trim($_POST['sku']);
    $price = (float) $_POST['price'];
    $stock = (int) $_POST['stock'];
    $description = trim($_POST['description']);

    if ($name === '' || $category <= 0 || $price <= 0 || $stock < 0) {

        $error = 'Mohon isi data produk dengan benar.';

    } else {

        $stmt = mysqli_prepare($conn, "
            UPDATE products SET
                category_id = ?,
                product_name = ?,
                sku = ?,
                price = ?,
                stock = ?,
                description = ?
            WHERE id_product = ?
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "issdisi",
            $category,
            $name,
            $sku,
            $price,
            $stock,
            $description,
            $id
        );

        if (mysqli_stmt_execute($stmt)) {

            header("Location: products.php?status=updated");
            exit;

        } else {

            $error = 'Gagal memperbarui produk. Periksa SKU agar tidak duplikat.';

        }
    }
}


// ==========================================
// HAPUS PRODUK
// ==========================================

if (isset($_POST['delete_product'])) {

    $id = (int) $_POST['id_product'];

    $stmt = mysqli_prepare($conn, "
        DELETE FROM products
        WHERE id_product = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {

        header("Location: products.php?status=deleted");
        exit;

    } else {

        $error = 'Produk tidak dapat dihapus.';

    }
}


// ==========================================
// PESAN STATUS
// ==========================================

if (isset($_GET['status'])) {

    $statuses = [
        'added' => 'Produk berhasil ditambahkan.',
        'updated' => 'Produk berhasil diperbarui.',
        'deleted' => 'Produk berhasil dihapus.'
    ];

    $message = $statuses[$_GET['status']] ?? '';
}


// ==========================================
// AMBIL DATA KATEGORI
// ==========================================

$categories = mysqli_query($conn, "
    SELECT *
    FROM categories
    ORDER BY category_name ASC
");


// ==========================================
// AMBIL DATA PRODUK UNTUK EDIT
// ==========================================

$editProduct = null;

if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare($conn, "
        SELECT *
        FROM products
        WHERE id_product = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $editProduct = mysqli_stmt_get_result($stmt)->fetch_assoc();
}


// ==========================================
// PENCARIAN PRODUK
// ==========================================

$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    $keyword = "%$search%";

    $stmt = mysqli_prepare($conn, "
        SELECT p.*, c.category_name
        FROM products p
        LEFT JOIN categories c
            ON p.category_id = c.id_category
        WHERE p.product_name LIKE ?
            OR p.sku LIKE ?
        ORDER BY p.id_product DESC
    ");

    mysqli_stmt_bind_param($stmt, "ss", $keyword, $keyword);
    mysqli_stmt_execute($stmt);

    $products = mysqli_stmt_get_result();

} else {

    $products = mysqli_query($conn, "
        SELECT p.*, c.category_name
        FROM products p
        LEFT JOIN categories c
            ON p.category_id = c.id_category
        ORDER BY p.id_product DESC
    ");

}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>NORWIN POS | Produk</title>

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
        <?php if ($message): ?>

            <div class="notice success">
                <?= e($message) ?>
            </div>

        <?php endif; ?>


        <?php if ($error): ?>

            <div class="notice error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>


        <!-- FORM PRODUK -->
        <div class="card product-form">

            <h2 class="section-title">
                <?= $editProduct ? 'Edit Produk' : 'Tambah Produk Baru' ?>
            </h2>

            <form method="POST" action="products.php">

                <?php if ($editProduct): ?>

                    <input
                        type="hidden"
                        name="id_product"
                        value="<?= e($editProduct['id_product']) ?>"
                    >

                <?php endif; ?>


                <div class="form-grid">

                    <!-- NAMA PRODUK -->
                    <div>

                        <label>Nama Produk</label>

                        <input
                            class="calc-input"
                            type="text"
                            name="product_name"
                            required
                            value="<?= e($editProduct['product_name'] ?? '') ?>"
                            placeholder="Contoh: Roti Cokelat"
                        >

                    </div>


                    <!-- KATEGORI -->
                    <div>

                        <label>Kategori</label>

                        <select
                            class="calc-input"
                            name="category_id"
                            required
                        >

                            <option value="">Pilih kategori</option>

                            <?php while ($cat = mysqli_fetch_assoc($categories)): ?>

                                <option
                                    value="<?= e($cat['id_category']) ?>"
                                    <?= isset($editProduct['category_id']) &&
                                    $editProduct['category_id'] == $cat['id_category']
                                        ? 'selected'
                                        : '' ?>
                                >

                                    <?= e($cat['category_name']) ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>


                    <!-- SKU -->
                    <div>

                        <label>SKU / Kode Produk</label>

                        <input
                            class="calc-input"
                            type="text"
                            name="sku"
                            value="<?= e($editProduct['sku'] ?? '') ?>"
                            placeholder="Contoh: NRW-011"
                        >

                    </div>


                    <!-- HARGA -->
                    <div>

                        <label>Harga (Rp)</label>

                        <input
                            class="calc-input"
                            type="number"
                            name="price"
                            min="1"
                            step="1"
                            required
                            value="<?= e($editProduct['price'] ?? '') ?>"
                            placeholder="Contoh: 25000"
                        >

                    </div>


                    <!-- STOK -->
                    <div>

                        <label>Stok</label>

                        <input
                            class="calc-input"
                            type="number"
                            name="stock"
                            min="0"
                            step="1"
                            required
                            value="<?= e($editProduct['stock'] ?? '') ?>"
                            placeholder="Contoh: 20"
                        >

                    </div>


                    <!-- DESKRIPSI -->
                    <div>

                        <label>Deskripsi</label>

                        <input
                            class="calc-input"
                            type="text"
                            name="description"
                            value="<?= e($editProduct['description'] ?? '') ?>"
                            placeholder="Deskripsi produk"
                        >

                    </div>

                </div>


                <!-- TOMBOL FORM -->
                <div class="form-actions">

                    <?php if ($editProduct): ?>

                        <button
                            type="submit"
                            name="update_product"
                            class="btn-primary"
                        >
                            Simpan Perubahan
                        </button>

                        <a
                            href="products.php"
                            class="btn-secondary"
                        >
                            Batal
                        </a>

                    <?php else: ?>

                        <button
                            type="submit"
                            name="add_product"
                            class="btn-primary"
                        >
                            + Tambah Produk
                        </button>

                    <?php endif; ?>

                </div>

            </form>

        </div>


        <!-- DAFTAR PRODUK -->
        <div class="card product-list">

            <div class="list-header">

                <h2 class="section-title">
                    Daftar Produk
                </h2>


                <!-- PENCARIAN -->
                <form method="GET" class="search-form">

                    <input
                        type="text"
                        name="search"
                        placeholder="Cari nama atau SKU..."
                        value="<?= e($search) ?>"
                    >

                    <button
                        type="submit"
                        class="btn-primary"
                    >
                        Cari
                    </button>

                    <?php if ($search !== ''): ?>

                        <a
                            href="products.php"
                            class="btn-secondary"
                        >
                            Reset
                        </a>

                    <?php endif; ?>

                </form>

            </div>


            <!-- TABEL PRODUK -->
            <div class="table-wrapper">

                <table class="product-table">

                    <thead>

                        <tr>
                            <th>No.</th>
                            <th>Produk</th>
                            <th>SKU</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php if (mysqli_num_rows($products) > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($row = mysqli_fetch_assoc($products)): ?>

                                <tr>

                                    <td>
                                        <?= $no++ ?>
                                    </td>

                                    <td>
                                        <?= e($row['product_name']) ?>
                                    </td>

                                    <td>
                                        <?= e($row['sku'] ?: '-') ?>
                                    </td>

                                    <td>
                                        <?= e($row['category_name'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= formatRupiah($row['price']) ?>
                                    </td>

                                    <td>
                                        <?= e($row['stock']) ?>
                                    </td>


                                    <!-- AKSI -->
                                    <td class="action-cell">

                                        <a
                                            class="btn-edit"
                                            href="products.php?edit=<?= e($row['id_product']) ?>"
                                        >
                                            Edit
                                        </a>


                                        <form
                                            method="POST"
                                            action="products.php"
                                            onsubmit="return confirm('Yakin ingin menghapus produk ini?')"
                                        >

                                            <input
                                                type="hidden"
                                                name="id_product"
                                                value="<?= e($row['id_product']) ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="delete_product"
                                                class="btn-delete"
                                            >
                                                Hapus
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endwhile; ?>


                        <?php else: ?>

                            <tr>

                                <td colspan="7" class="empty">
                                    Produk tidak ditemukan.
                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>


        <!-- FOOTER -->
        <?php include 'footer.php'; ?>

    </main>

</div>

</body>
</html>
