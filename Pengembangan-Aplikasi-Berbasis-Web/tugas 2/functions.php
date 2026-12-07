
<?php

// Menghitung diskon berdasarkan total belanja
function hitungDiskon($totalBelanja) {

    $diskon = 0;

    if ($totalBelanja >= 100000) {
        $diskon = $totalBelanja * 0.10;
    } elseif ($totalBelanja >= 50000) {
        $diskon = $totalBelanja * 0.05;
    }

    return $diskon;
}

// Format angka menjadi Rupiah
function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

?>
