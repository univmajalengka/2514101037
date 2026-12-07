# NORWIN POS

**NORWIN POS** adalah aplikasi Point of Sale (POS) berbasis web yang digunakan untuk mengelola produk, kategori, transaksi penjualan, dan laporan penjualan.

Aplikasi ini dibuat sebagai proyek mata kuliah Pemrograman Aplikasi Berbasis Web (PABW).

## Fitur Aplikasi

- Dashboard untuk melihat ringkasan penjualan.
- Manajemen produk (tambah, edit, hapus, dan pencarian).
- Manajemen kategori produk.
- Halaman kasir dengan keranjang belanja.
- Perhitungan diskon otomatis.
- Pemilihan metode pembayaran.
- Riwayat dan detail transaksi.
- Laporan penjualan berdasarkan rentang tanggal.
- Pengaturan informasi toko.

## Ketentuan Diskon

Aplikasi menerapkan ketentuan diskon berdasarkan total belanja:

| Total Belanja | Diskon |
|---|---:|
| Rp100.000 atau lebih | 10% |
| Rp50.000 – Rp99.999 | 5% |
| Di bawah Rp50.000 | 0% |

Perhitungan diskon menggunakan fungsi `hitungDiskon($totalBelanja)` pada PHP.

## Teknologi yang Digunakan

- PHP Native
- MySQL
- HTML
- CSS
- JavaScript
- XAMPP
- Visual Studio Code

## Instalasi

1. Install dan jalankan XAMPP.
2. Salin folder `PABW-P6-8` ke dalam direktori `htdocs`.
3. Jalankan Apache dan MySQL melalui XAMPP Control Panel.
4. Buka phpMyAdmin melalui `http://localhost/phpmyadmin`.
5. Buat database dengan nama `norwin_pos`.
6. Import file `database.sql` ke database tersebut.
7. Pastikan konfigurasi database pada `database.php` sudah sesuai.
8. Buka aplikasi melalui browser:

   `http://localhost/PABW-P6-8/`

## Struktur Database

Database `norwin_pos` terdiri dari beberapa tabel utama:

- `categories`
- `products`
- `transactions`
- `transaction_details`
- `settings`

## Informasi Proyek

- **Nama Aplikasi:** NORWIN POS
- **Versi:** 1.0.0
- **Jenis:** Web-Based Point of Sale
- **Bahasa:** Indonesia
- **Tema:** Dark Elegant

---

Dibuat untuk memenuhi tugas mata kuliah Pemrograman Aplikasi Berbasis Web.