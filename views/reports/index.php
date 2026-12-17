<?php
require __DIR__ . '/../layouts/header.php';
$monthValue = $_GET['month'] ?? date('Y-m');
?>
<style>
@media print {
    #sidebar, .topbar, footer, .no-print { display: none !important; }
    .main-content, main { margin: 0 !important; padding: 0 !important; }
    .card { box-shadow: none !important; border: 1px solid #dee2e6 !important; break-inside: avoid; }
    .print-header { display: block !important; }
}
.print-header { display: none; }
</style>

<main class="p-3 p-md-4 flex-grow-1">
    <!-- Kop Khusus Saat Dicetak -->
    <div class="print-header text-center mb-4">
        <h1 class="h4 fw-bold mb-0">JANTI PARK VEHICLE MONITORING SYSTEM</h1>
        <p class="mb-0 small">Laporan Kendaraan &amp; Keuangan — <?= e($periodLabel) ?></p>
        <small class="text-muted">Dicetak pada: <?= date('d/m/Y H:i:s') ?></small>
        <hr>
    </div>

    <!-- Filter Periode -->
    <section class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <input type="hidden" name="page" value="reports">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Mode Rekap</label>
                    <select name="mode" id="reportMode" class="form-select form-select-sm">
                        <option value="harian" <?= $mode === 'harian' ? 'selected' : '' ?>>Harian / Rentang</option>
                        <option value="bulanan" <?= $mode === 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                    </select>
                </div>

                <div class="col-md-3 mode-harian <?= $mode === 'bulanan' ? 'd-none' : '' ?>">
                    <label class="form-label small fw-semibold">Dari Tanggal</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="<?= e($startDate) ?>">
                </div>
                <div class="col-md-3 mode-harian <?= $mode === 'bulanan' ? 'd-none' : '' ?>">
                    <label class="form-label small fw-semibold">Sampai Tanggal</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="<?= e($endDate) ?>">
                </div>

                <div class="col-md-3 mode-bulanan <?= $mode === 'harian' ? 'd-none' : '' ?>">
                    <label class="form-label small fw-semibold">Pilih Bulan</label>
                    <input type="month" name="month" class="form-control form-control-sm" value="<?= e($monthValue) ?>">
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-funnel me-1"></i> Tampilkan
                    </button>
                </div>
                <div class="col-md-2">
                    <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm w-100">
                        <i class="bi bi-printer me-1"></i> Cetak Laporan
                    </button>
                </div>
            </form>
        </div>
    </section>

    <p class="text-muted small mb-3 no-print">Menampilkan data untuk: <strong><?= e($periodLabel) ?></strong></p>

    <!-- 1. Laporan Kendaraan -->
    <section class="mb-4" aria-labelledby="lapKendaraan">
        <h2 id="lapKendaraan" class="h5 fw-bold mb-3">A. Laporan Kendaraan</h2>

        <div class="row g-3 mb-3">
            <article class="col-6 col-md-2"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Masuk</small><div class="h4 fw-bold mb-0"><?= $vehicleReport['total_masuk'] ?></div></div></div></article>
            <article class="col-6 col-md-2"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Keluar</small><div class="h4 fw-bold mb-0"><?= $vehicleReport['total_keluar'] ?></div></div></div></article>
            <article class="col-6 col-md-2"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Motor</small><div class="h4 fw-bold mb-0 text-primary"><?= $vehicleReport['total_motor'] ?></div></div></div></article>
            <article class="col-6 col-md-2"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Mobil</small><div class="h4 fw-bold mb-0 text-success"><?= $vehicleReport['total_mobil'] ?></div></div></div></article>
            <article class="col-6 col-md-2"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Kereta Kelinci</small><div class="h4 fw-bold mb-0 text-warning"><?= $vehicleReport['total_kereta_kelinci'] ?></div></div></div></article>
            <article class="col-6 col-md-2"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Mini Bus</small><div class="h4 fw-bold mb-0 text-danger"><?= $vehicleReport['total_mini_bus'] ?></div></div></div></article>
        </div>

        <div class="card border-0 shadow-sm">
            <header class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">Rekap Harian Kendaraan</h3></header>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Tanggal</th>
                                <th>Masuk</th>
                                <th>Keluar</th>
                                <th>Motor</th>
                                <th>Mobil</th>
                                <th>Kereta Kelinci</th>
                                <th>Mini Bus</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($vehicleReport['daily'])): ?>
                                <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada data kendaraan pada periode ini.</td></tr>
                            <?php else: foreach ($vehicleReport['daily'] as $d): ?>
                                <tr>
                                    <td class="ps-3 fw-semibold"><?= e(date('d/m/Y', strtotime($d['tanggal']))) ?></td>
                                    <td><?= (int)$d['masuk'] ?></td>
                                    <td><?= (int)$d['keluar'] ?></td>
                                    <td><?= (int)$d['motor'] ?></td>
                                    <td><?= (int)$d['mobil'] ?></td>
                                    <td><?= (int)$d['kereta_kelinci'] ?></td>
                                    <td><?= (int)$d['mini_bus'] ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Laporan Keuangan -->
    <section aria-labelledby="lapKeuangan">
        <h2 id="lapKeuangan" class="h5 fw-bold mb-3">B. Laporan Keuangan</h2>

        <div class="row g-3 mb-3">
            <article class="col-md-3"><div class="card border-0 shadow-sm border-start border-4 border-success"><div class="card-body py-2"><small class="text-muted">Total Pendapatan</small><div class="h5 fw-bold text-success mb-0"><?= e(format_rupiah($financialReport['total_pendapatan'])) ?></div></div></div></article>
            <article class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Pendapatan Tunai</small><div class="h5 fw-bold mb-0"><?= e(format_rupiah($financialReport['pendapatan_tunai'])) ?></div></div></div></article>
            <article class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Pendapatan QRIS</small><div class="h5 fw-bold mb-0"><?= e(format_rupiah($financialReport['pendapatan_qris'])) ?></div></div></div></article>
            <article class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body py-2"><small class="text-muted">Transaksi Berhasil</small><div class="h5 fw-bold mb-0"><?= $financialReport['total_transaksi'] ?></div></div></div></article>
        </div>

        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <header class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">Pendapatan per Kategori</h3></header>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0 small">
                            <thead class="table-light"><tr><th class="ps-3">Kategori</th><th>Jml</th><th class="text-end pe-3">Total</th></tr></thead>
                            <tbody>
                                <?php if (empty($financialReport['by_category'])): ?>
                                    <tr><td colspan="3" class="text-center text-muted py-3">Belum ada pendapatan.</td></tr>
                                <?php else: foreach ($financialReport['by_category'] as $c): ?>
                                    <tr>
                                        <td class="ps-3"><?= e(format_category($c['vehicle_category'])) ?></td>
                                        <td><?= (int)$c['jumlah_transaksi'] ?></td>
                                        <td class="text-end pe-3 fw-semibold"><?= e(format_rupiah($c['total'])) ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm h-100">
                    <header class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">Riwayat Pembayaran Lunas</h3></header>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0 small">
                                <thead class="table-light"><tr><th class="ps-3">Kode Bayar</th><th>Transaksi</th><th>Kategori</th><th>Metode</th><th>Nominal</th><th>Waktu</th></tr></thead>
                                <tbody>
                                    <?php if (empty($financialReport['history'])): ?>
                                        <tr><td colspan="6" class="text-center text-muted py-3">Belum ada riwayat pembayaran lunas.</td></tr>
                                    <?php else: foreach ($financialReport['history'] as $h): ?>
                                        <tr>
                                            <td class="ps-3 fw-semibold"><?= e($h['payment_code']) ?></td>
                                            <td><?= e($h['transaction_code']) ?></td>
                                            <td><?= e(format_category($h['vehicle_category'])) ?></td>
                                            <td><?= strtoupper(e($h['payment_method'])) ?></td>
                                            <td class="fw-semibold text-success"><?= e(format_rupiah($h['amount_due'])) ?></td>
                                            <td><?= e($h['paid_at']) ?></td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
document.getElementById('reportMode')?.addEventListener('change', function () {
    const isBulanan = this.value === 'bulanan';
    document.querySelectorAll('.mode-harian').forEach(el => el.classList.toggle('d-none', isBulanan));
    document.querySelectorAll('.mode-bulanan').forEach(el => el.classList.toggle('d-none', !isBulanan));
});
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
