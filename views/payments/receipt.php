<?php
$mins = max(0, (int)$payment['duration_minutes']);
$durationText = floor($mins / 60) . ' jam ' . ($mins % 60) . ' menit';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk <?= e($payment['transaction_code']) ?></title>
    <link href="<?= e(BASE_URL) ?>/assets/css/receipt.css" rel="stylesheet">
</head>
<body>
    <main class="receipt">
        <header class="text-center">
            <h1 class="title"><?= e(strtoupper($setting['park_name'] ?? 'JANTI PARK')) ?></h1>
            <p class="subtitle">Struk Pembayaran Parkir</p>
        </header>

        <div class="divider"></div>

        <table class="info">
            <tr><td>ID Transaksi</td><td class="right"><?= e($payment['transaction_code']) ?></td></tr>
            <tr><td>Tanggal</td><td class="right"><?= e(date('d/m/Y', strtotime($payment['paid_at'] ?: $payment['entry_time']))) ?></td></tr>
            <tr><td>Jenis Kendaraan</td><td class="right"><?= e(format_category($payment['vehicle_category'])) ?></td></tr>
            <?php if (!empty($payment['plate_number'])): ?>
                <tr><td>No. Polisi</td><td class="right"><?= e($payment['plate_number']) ?></td></tr>
            <?php endif; ?>
            <tr><td>Masuk</td><td class="right"><?= e(date('H:i:s', strtotime($payment['entry_time']))) ?></td></tr>
            <tr><td>Keluar</td><td class="right"><?= e($payment['exit_time'] ? date('H:i:s', strtotime($payment['exit_time'])) : '-') ?></td></tr>
            <tr><td>Durasi</td><td class="right"><?= e($durationText) ?></td></tr>
        </table>

        <div class="divider"></div>

        <table class="info">
            <tr><td>Tarif Parkir</td><td class="right"><?= e(format_rupiah($payment['amount_due'])) ?></td></tr>
            <tr><td>Metode</td><td class="right"><?= strtoupper(e($payment['payment_method'])) ?></td></tr>
            <tr class="total"><td>TOTAL</td><td class="right"><?= e(format_rupiah($payment['amount_due'])) ?></td></tr>
            <?php if ($payment['payment_method'] === 'tunai'): ?>
                <tr><td>Diterima</td><td class="right"><?= e(format_rupiah($payment['amount_paid'])) ?></td></tr>
                <tr><td>Kembalian</td><td class="right"><?= e(format_rupiah($payment['change_amount'])) ?></td></tr>
            <?php endif; ?>
            <tr><td>Status</td><td class="right bold"><?= strtoupper(e(str_replace('_', ' ', $payment['payment_status']))) ?></td></tr>
        </table>

        <div class="divider"></div>

        <footer class="text-center small">
            <p>Petugas: <?= e($payment['verified_by_name'] ?: '-') ?></p>
            <p>Terima kasih atas kunjungan Anda!</p>
        </footer>
    </main>

    <div class="actions no-print">
        <button onclick="window.print()" class="btn-print">Cetak Struk</button>
        <a href="<?= e(BASE_URL) ?>/index.php?page=payments" class="btn-back">Kembali</a>
    </div>
</body>
</html>
