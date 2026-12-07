
<?php

require_once 'database.php';
require_once 'functions.php';


// ==========================================
// KEAMANAN OUTPUT
// ==========================================

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}


$pesan = '';
$jenisPesan = 'success';


// ==========================================
// PROSES TAMBAH KATEGORI
// ==========================================

if (isset($_POST['tambah_kategori'])) {

    $nama = trim($_POST['category_name']);

    if ($nama === '') {

        $pesan = 'Nama kategori tidak boleh kosong.';
        $jenisPesan = 'error';

    } else {

        // Cek kategori duplikat
        $cek = mysqli_prepare($conn, "
            SELECT id_category
            FROM categories
            WHERE LOWER(category_name) = LOWER(?)
        ");

        mysqli_stmt_bind_param($cek, "s", $nama);
        mysqli_stmt_execute($cek);

        $hasilCek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasilCek) > 0) {

            $pesan = 'Kategori tersebut sudah tersedia.';
            $jenisPesan = 'error';

        } else {

            $stmt = mysqli_prepare($conn, "
                INSERT INTO categories (category_name)
                VALUES (?)
            ");

            mysqli_stmt_bind_param($stmt, "s", $nama);

            if (mysqli_stmt_execute($stmt)) {

                header("Location: categories.php?status=tambah");
                exit;

            } else {

                $pesan = 'Gagal menambahkan kategori.';
                $jenisPesan = 'error';

            }
        }
    }
}


// ==========================================
// PROSES EDIT KATEGORI
// ==========================================

if (isset($_POST['edit_kategori'])) {

    $id = (int) $_POST['id_category'];
    $nama = trim($_POST['category_name']);

    if ($nama === '') {

        $pesan = 'Nama kategori tidak boleh kosong.';
        $jenisPesan = 'error';

    } else {

        // Cek nama kategori duplikat
        $cek = mysqli_prepare($conn, "
            SELECT id_category
            FROM categories
            WHERE LOWER(category_name) = LOWER(?)
            AND id_category != ?
        ");

        mysqli_stmt_bind_param($cek, "si", $nama, $id);
        mysqli_stmt_execute($cek);

        $hasilCek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasilCek) > 0) {

            $pesan = 'Nama kategori sudah digunakan.';
            $jenisPesan = 'error';

        } else {

            $stmt = mysqli_prepare($conn, "
                UPDATE categories
                SET category_name = ?
                WHERE id_category = ?
            ");

            mysqli_stmt_bind_param($stmt, "si", $nama, $id);

            if (mysqli_stmt_execute($stmt)) {

                header("Location: categories.php?status=edit");
                exit;

            } else {

                $pesan = 'Gagal mengubah kategori.';
                $jenisPesan = 'error';

            }
        }
    }
}


// ==========================================
// PROSES HAPUS KATEGORI
// ==========================================

if (isset($_POST['hapus_kategori'])) {

    $id = (int) $_POST['id_category'];

    // Pastikan kategori belum digunakan produk
    $cek = mysqli_prepare($conn, "
        SELECT COUNT(*) AS total
        FROM products
        WHERE category_id = ?
    ");

    mysqli_stmt_bind_param($cek, "i", $id);
    mysqli_stmt_execute($cek);

    $dataCek = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

    if ($dataCek['total'] > 0) {

        $pesan = 'Kategori tidak bisa dihapus karena masih digunakan oleh produk.';
        $jenisPesan = 'error';

    } else {

        $stmt = mysqli_prepare($conn, "
            DELETE FROM categories
            WHERE id_category = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {

            header("Location: categories.php?status=hapus");
            exit;

        } else {

            $pesan = 'Gagal menghapus kategori.';
            $jenisPesan = 'error';

        }
    }
}


// ==========================================
// NOTIFIKASI
// ==========================================

if (isset($_GET['status'])) {

    $status = $_GET['status'];

    if ($status === 'tambah') {

        $pesan = 'Kategori berhasil ditambahkan.';

    } elseif ($status === 'edit') {

        $pesan = 'Kategori berhasil diperbarui.';

    } elseif ($status === 'hapus') {

        $pesan = 'Kategori berhasil dihapus.';

    }
}


// ==========================================
// DATA KATEGORI YANG SEDANG DIEDIT
// ==========================================

$dataEdit = null;

if (isset($_GET['edit'])) {

    $idEdit = (int) $_GET['edit'];

    $stmt = mysqli_prepare($conn, "
        SELECT *
        FROM categories
        WHERE id_category = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $idEdit);
    mysqli_stmt_execute($stmt);

    $dataEdit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}


// ==========================================
// PENCARIAN KATEGORI
// ==========================================

$keyword = trim($_GET['cari'] ?? '');

if ($keyword !== '') {

    $search = "%" . $keyword . "%";

    $stmt = mysqli_prepare($conn, "
        SELECT
            c.id_category,
            c.category_name,
            c.created_at,
            COUNT(p.id_product) AS total_produk
        FROM categories c
        LEFT JOIN products p
            ON c.id_category = p.category_id
        WHERE c.category_name LIKE ?
        GROUP BY c.id_category
        ORDER BY c.id_category DESC
    ");

    mysqli_stmt_bind_param($stmt, "s", $search);

} else {

    $stmt = mysqli_prepare($conn, "
        SELECT
            c.id_category,
            c.category_name,
            c.created_at,
            COUNT(p.id_product) AS total_produk
        FROM categories c
        LEFT JOIN products p
            ON c.id_category = p.category_id
        GROUP BY c.id_category
        ORDER BY c.id_category DESC
    ");

}

mysqli_stmt_execute($stmt);

$kategori = mysqli_stmt_get_result($stmt);


// ==========================================
// TOTAL KATEGORI
// ==========================================

$totalKategori = mysqli_num_rows($kategori);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>NORWIN POS | Kategori</title>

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


        <!-- FORM DAN INFORMASI -->
        <div class="content-grid">

            <!-- FORM KATEGORI -->
            <div class="card">

                <h2 class="section-title">
                    <?= $dataEdit ? 'Edit Kategori' : 'Tambah Kategori' ?>
                </h2>

                <p class="card-label">
                    <?= $dataEdit
                        ? 'Ubah informasi kategori produk.'
                        : 'Tambahkan kategori baru untuk mengelompokkan produk.' ?>
                </p>


                <form method="POST" action="categories.php">

                    <?php if ($dataEdit): ?>

                        <input
                            type="hidden"
                            name="id_category"
                            value="<?= e($dataEdit['id_category']) ?>"
                        >

                    <?php endif; ?>


                    <label for="category_name">
                        Nama Kategori
                    </label>

                    <input
                        type="text"
                        id="category_name"
                        name="category_name"
                        class="calc-input"
                        placeholder="Contoh: Aksesoris"
                        value="<?= e($dataEdit['category_name'] ?? '') ?>"
                        required
                    >


                    <div class="form-actions">

                        <?php if ($dataEdit): ?>

                            <button
                                type="submit"
                                name="edit_kategori"
                                class="btn btn-primary"
                            >
                                Simpan Perubahan
                            </button>

                            <a
                                href="categories.php"
                                class="btn btn-secondary"
                            >
                                Batal
                            </a>

                        <?php else: ?>

                            <button
                                type="submit"
                                name="tambah_kategori"
                                class="btn btn-primary"
                            >
                                + Tambah Kategori
                            </button>

                        <?php endif; ?>

                    </div>

                </form>

            </div>


            <!-- INFORMASI KATEGORI -->
            <div class="card">

                <h2 class="section-title">
                    Informasi Kategori
                </h2>

                <p class="card-label">
                    Kategori digunakan untuk mengelompokkan produk agar
                    pengelolaan inventaris lebih teratur.
                </p>


                <div class="result-row">

                    <span>Total Kategori</span>

                    <strong>
                        <?= number_format($totalKategori, 0, ',', '.') ?>
                    </strong>

                </div>


                <div class="result-row">

                    <span>Fitur Pengelolaan</span>

                    <strong>CRUD</strong>

                </div>

            </div>

        </div>


        <!-- TABEL KATEGORI -->
        <div class="card table-card">

            <div class="table-header">

                <div>

                    <h2 class="section-title">
                        Daftar Kategori
                    </h2>

                    <p class="card-label">
                        Seluruh kategori yang tersedia di sistem.
                    </p>

                </div>


                <!-- PENCARIAN -->
                <form method="GET" action="categories.php" class="search-form">

                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari kategori..."
                        value="<?= e($keyword) ?>"
                    >

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Cari
                    </button>

                    <?php if ($keyword !== ''): ?>

                        <a
                            href="categories.php"
                            class="btn btn-secondary"
                        >
                            Reset
                        </a>

                    <?php endif; ?>

                </form>

            </div>


            <!-- ISI TABEL -->
            <div class="table-wrapper">

                <table class="data-table">

                    <thead>

                        <tr>

                            <th>No.</th>
                            <th>Nama Kategori</th>
                            <th>Jumlah Produk</th>
                            <th>Tanggal Dibuat</th>
                            <th>Aksi</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php if (mysqli_num_rows($kategori) > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($row = mysqli_fetch_assoc($kategori)): ?>

                                <tr>

                                    <td>
                                        <?= $no++ ?>
                                    </td>


                                    <td>

                                        <strong>
                                            <?= e($row['category_name']) ?>
                                        </strong>

                                    </td>


                                    <td>

                                        <?= number_format($row['total_produk'], 0, ',', '.') ?>
                                        produk

                                    </td>


                                    <td>

                                        <?= $row['created_at']
                                            ? date('d-m-Y', strtotime($row['created_at']))
                                            : '-' ?>

                                    </td>


                                    <!-- AKSI -->
                                    <td>

                                        <div class="action-buttons">

                                            <a
                                                href="categories.php?edit=<?= e($row['id_category']) ?>"
                                                class="btn btn-secondary"
                                            >
                                                Edit
                                            </a>


                                            <form
                                                method="POST"
                                                action="categories.php"
                                                onsubmit="return confirm('Yakin ingin menghapus kategori ini?')"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="id_category"
                                                    value="<?= e($row['id_category']) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="hapus_kategori"
                                                    class="btn btn-danger"
                                                >
                                                    Hapus
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endwhile; ?>


                        <?php else: ?>

                            <tr>

                                <td colspan="5" class="empty-state">
                                    Kategori tidak ditemukan.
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
