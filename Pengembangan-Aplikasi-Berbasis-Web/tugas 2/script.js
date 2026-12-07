
const nominal = document.getElementById('nominal');

nominal.addEventListener('input', function () {

    const totalBelanja = Math.max(0, Number(this.value) || 0);

    let persentase = 0;

    if (totalBelanja >= 100000) {
        persentase = 10;
    } else if (totalBelanja >= 50000) {
        persentase = 5;
    }

    const diskon = totalBelanja * persentase / 100;
    const totalBayar = totalBelanja - diskon;

    const rupiah = angka =>
        'Rp ' + Math.round(angka).toLocaleString('id-ID');

    document.getElementById('persentase').textContent =
        persentase + '%';

    document.getElementById('potongan').textContent =
        rupiah(diskon);

    document.getElementById('totalBayar').textContent =
        rupiah(totalBayar);
});
