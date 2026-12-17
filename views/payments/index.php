<?php
require __DIR__ . '/../layouts/header.php';
$flash = get_flash();
$qrisPath = $setting['qris_image_path'] ?? 'assets/images/qris-janti-park.png';
$qrisFullPath = __DIR__ . '/../../public/' . ltrim($qrisPath, '/');
$qrisExists = is_file($qrisFullPath);
?>
<main class="p-3 p-md-4 flex-grow-1">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show"><?= e($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if ($selectedPayment && $selectedPayment['payment_status'] === 'belum_dibayar'): ?>
        <section class="card border-0 shadow-sm border-top border-4 border-primary mb-4">
            <header class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Proses Pembayaran: <?= e($selectedPayment['transaction_code']) ?></h2>
                <a href="<?= e(BASE_URL) ?>/index.php?page=payments" class="btn btn-sm btn-outline-secondary">Tutup Panel</a>
            </header>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-5">
                        <ul class="list-group list-group-flush small">
                            <li class="list-group-item d-flex justify-content-between px-0"><span>ID Transaksi</span><strong><?= e($selectedPayment['transaction_code']) ?></strong></li>
                            <li class="list-group-item d-flex justify-content-between px-0"><span>Kategori</span><strong><?= e(format_category($selectedPayment['vehicle_category'])) ?></strong></li>
                            <li class="list-group-item d-flex justify-content-between px-0"><span>Nomor Polisi</span><strong><?= e($selectedPayment['plate_number'] ?: '-') ?></strong></li>
                            <li class="list-group-item d-flex justify-content-between px-0"><span>Waktu Masuk</span><span><?= e($selectedPayment['entry_time']) ?></span></li>
                            <li class="list-group-item d-flex justify-content-between px-0"><span>Waktu Keluar</span><span><?= e($selectedPayment['exit_time'] ?: '-') ?></span></li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="fw-bold">Total Tagihan (Flat)</span>
                                <strong class="fs-5 text-success"><?= e(format_rupiah($selectedPayment['rate_snapshot'])) ?></strong>
                            </li>
                        </ul>
                    </div>

                    <div class="col-md-7">
                        <form method="POST" action="<?= e(BASE_URL) ?>/index.php?page=payments-confirm" id="paymentForm" data-amount-due="<?= (float)$selectedPayment['rate_snapshot'] ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="payment_id" value="<?= (int)$selectedPayment['id'] ?>">

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Metode Pembayaran</label>
                                <div class="btn-group w-100" role="group">
                                    <input type="radio" class="btn-check" name="payment_method" id="methodTunai" value="tunai" checked>
                                    <label class="btn btn-outline-primary" for="methodTunai"><i class="bi bi-cash-stack me-1"></i> Tunai</label>

                                    <input type="radio" class="btn-check" name="payment_method" id="methodQris" value="qris">
                                    <label class="btn btn-outline-primary" for="methodQris"><i class="bi bi-qr-code-scan me-1"></i> QRIS Statis</label>
                                </div>
                            </div>

                            <!-- Panel Tunai -->
                            <div id="tunaiPanel">
                                <div class="mb-2">
                                    <label for="amountPaid" class="form-label small fw-semibold">Uang Diterima (Rp)</label>
                                    <input type="number" step="500" min="0" name="amount_paid" id="amountPaid" class="form-control form-control-lg" value="<?= (int)$selectedPayment['rate_snapshot'] ?>">
                                </div>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <?php foreach ([2000, 5000, 10000, 15000, 20000, 50000, 100000] as $quick): ?>
                                        <button type="button" class="btn btn-sm btn-outline-secondary quick-cash" data-value="<?= $quick ?>">Rp<?= number_format($quick, 0, ',', '.') ?></button>
                                    <?php endforeach; ?>
                                </div>
                                <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3">
                                    <span class="small fw-semibold">Uang Kembalian:</span>
                                    <strong class="fs-5 text-primary" id="changeDisplay">Rp0</strong>
                                </div>
                            </div>

                            <!-- Panel QRIS -->
                            <div id="qrisPanel" class="d-none">
                                <div class="mb-3">
                                    <button type="button" class="btn btn-outline-dark btn-sm mb-2" data-bs-toggle="modal" data-bs-target="#qrisModal">
                                        <i class="bi bi-qr-code me-1"></i> Tampilkan Kode QRIS Janti Park
                                    </button>
                                    <div class="p-3 bg-light border rounded small text-muted">
                                        Minta pelanggan memindai QRIS sebesar <strong><?= e(format_rupiah($selectedPayment['rate_snapshot'])) ?></strong>. Periksa mutasi/notifikasi sebelum mengonfirmasi.
                                    </div>
                                </div>
                                <div class="form-check p-3 bg-warning bg-opacity-10 border border-warning rounded mb-3">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" name="qris_verified" id="qrisVerified">
                                    <label class="form-check-label small fw-semibold" for="qrisVerified">
                                        Saya sudah memeriksa dan memastikan pembayaran QRIS berhasil diterima.
                                    </label>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small">Catatan (Opsional)</label>
                                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Contoh: Uang pas / ref QRIS">
                            </div>

                            <button type="submit" id="confirmPayBtn" class="btn btn-success w-100 py-2 fw-semibold">
                                <i class="bi bi-check-circle me-1"></i> Konfirmasi Pembayaran Lunas
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <!-- Modal QRIS -->
        <div class="modal fade" id="qrisModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content text-center">
                    <div class="modal-header">
                        <h5 class="modal-title">QRIS <?= e($setting['park_name'] ?? 'Janti Park') ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="fw-bold fs-5 text-success mb-3"><?= e(format_rupiah($selectedPayment['rate_snapshot'])) ?></p>
                        <?php if ($qrisExists): ?>
                            <img src="<?= e(BASE_URL . '/' . ltrim($qrisPath, '/')) ?>" alt="QRIS Janti Park" class="img-fluid rounded border" style="max-height: 320px;">
                        <?php else: ?>
                            <div class="alert alert-warning small mb-0">
                                File gambar QRIS belum diunggah. Simpan gambar QRIS resmi Anda ke:<br>
                                <code>public/<?= e($qrisPath) ?></code>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Daftar Tagihan & Riwayat Pembayaran -->
    <section class="card border-0 shadow-sm">
        <header class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Daftar Tagihan &amp; Riwayat Pembayaran</h2>
            <a href="<?= e(BASE_URL) ?>/index.php?page=transactions-exit" class="btn btn-sm btn-outline-success">Proses Kendaraan Keluar</a>
        </header>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <input type="hidden" name="page" value="payments">
                <div class="col-md-5"><input type="text" name="search" class="form-control form-control-sm" placeholder="Cari kode bayar, transaksi, atau plat..." value="<?= e($search) ?>"></div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        <option value="belum_dibayar" <?= $status === 'belum_dibayar' ? 'selected' : '' ?>>Belum Dibayar</option>
                        <option value="lunas" <?= $status === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                        <option value="dibatalkan" <?= $status === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-outline-primary btn-sm w-100">Filter</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Bayar</th>
                            <th>ID Transaksi</th>
                            <th>Kategori</th>
                            <th>Tagihan</th>
                            <th>Metode</th>
                            <th>Status</th>
                            <th>Waktu Bayar</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data pembayaran.</td></tr>
                        <?php else: foreach ($payments as $p): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($p['payment_code']) ?></td>
                                <td><?= e($p['transaction_code']) ?></td>
                                <td><?= e(format_category($p['vehicle_category'])) ?></td>
                                <td class="fw-semibold"><?= e(format_rupiah($p['amount_due'])) ?></td>
                                <td><?= strtoupper(e($p['payment_method'])) ?></td>
                                <td>
                                    <span class="badge <?= $p['payment_status'] === 'lunas' ? 'bg-success' : ($p['payment_status'] === 'dibatalkan' ? 'bg-secondary' : 'bg-danger') ?>">
                                        <?= e(str_replace('_', ' ', $p['payment_status'])) ?>
                                    </span>
                                </td>
                                <td><?= e($p['paid_at'] ?: '-') ?></td>
                                <td class="text-end">
                                    <?php if ($p['payment_status'] === 'belum_dibayar'): ?>
                                        <a href="<?= e(BASE_URL) ?>/index.php?page=payments&trx=<?= (int)$p['transaction_id'] ?>" class="btn btn-sm btn-primary">Bayar</a>
                                    <?php elseif ($p['payment_status'] === 'lunas'): ?>
                                        <a href="<?= e(BASE_URL) ?>/index.php?page=payments-receipt&id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-dark">
                                            <i class="bi bi-printer me-1"></i> Struk
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>

<script src="<?= e(BASE_URL) ?>/assets/js/payment.js"></script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
