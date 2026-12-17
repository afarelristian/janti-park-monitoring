<?php
require __DIR__ . '/../layouts/header.php';
$flash = get_flash();
$rows = $result['rows'];
?>
<main class="p-3 p-md-4 flex-grow-1">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm">
        <header class="card-header bg-white py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <div>
                <h2 class="h6 fw-bold mb-0">Data Transaksi Parkir</h2>
                <span class="text-muted small">Total: <?= (int)$result['total'] ?> transaksi</span>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= e(BASE_URL) ?>/index.php?page=transactions-entry" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Catat Masuk
                </a>
                <a href="<?= e(BASE_URL) ?>/index.php?page=transactions-exit" class="btn btn-sm btn-success">
                    <i class="bi bi-box-arrow-right me-1"></i> Proses Keluar
                </a>
            </div>
        </header>

        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <input type="hidden" name="page" value="transactions">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari ID transaksi / plat nomor..." value="<?= e($search) ?>">
                </div>
                <div class="col-md-3">
                    <select name="category" class="form-select form-select-sm">
                        <option value="">Semua Kategori</option>
                        <option value="motor" <?= $category === 'motor' ? 'selected' : '' ?>>Motor</option>
                        <option value="mobil" <?= $category === 'mobil' ? 'selected' : '' ?>>Mobil</option>
                        <option value="kereta_kelinci" <?= $category === 'kereta_kelinci' ? 'selected' : '' ?>>Kereta Kelinci</option>
                        <option value="mini_bus" <?= $category === 'mini_bus' ? 'selected' : '' ?>>Mini Bus</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        <option value="sedang_parkir" <?= $status === 'sedang_parkir' ? 'selected' : '' ?>>Sedang Parkir</option>
                        <option value="selesai" <?= $status === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                        <option value="dibatalkan" <?= $status === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">Filter</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Kategori</th>
                            <th>Plat</th>
                            <th>Masuk</th>
                            <th>Keluar</th>
                            <th>Tarif</th>
                            <th>Status</th>
                            <th>Bayar</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data transaksi.</td></tr>
                        <?php else: foreach ($rows as $row): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($row['transaction_code']) ?></td>
                                <td><?= e(format_category($row['vehicle_category'])) ?></td>
                                <td><?= e($row['plate_number'] ?: '-') ?></td>
                                <td><?= e($row['entry_time']) ?></td>
                                <td><?= e($row['exit_time'] ?: '-') ?></td>
                                <td><?= e(format_rupiah($row['rate_snapshot'])) ?></td>
                                <td>
                                    <span class="badge <?= $row['status'] === 'sedang_parkir' ? 'bg-warning text-dark' : ($row['status'] === 'selesai' ? 'bg-success' : 'bg-secondary') ?>">
                                        <?= e(str_replace('_', ' ', $row['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= $row['payment_status'] === 'lunas' ? 'bg-success' : ($row['payment_status'] === 'dibatalkan' ? 'bg-secondary' : 'bg-danger') ?>">
                                        <?= e(str_replace('_', ' ', $row['payment_status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <?php if (has_role('admin') && $row['payment_status'] !== 'lunas' && $row['status'] !== 'dibatalkan'): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal<?= (int)$row['id'] ?>">
                                            Batalkan
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <nav aria-label="Pagination">
                <ul class="pagination pagination-sm justify-content-end mb-0">
                    <?php for ($i = 1; $i <= $result['totalPages']; $i++): ?>
                        <li class="page-item <?= $i === $result['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(BASE_URL) ?>/index.php?page=transactions&p=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>&status=<?= urlencode($status) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    </section>

    <!-- Modal Pembatalan (di luar table & card, dengan <div class="modal-content"> terpisah) -->
    <?php foreach ($rows as $row): ?>
        <?php if (has_role('admin') && $row['payment_status'] !== 'lunas' && $row['status'] !== 'dibatalkan'): ?>
            <div class="modal fade" id="cancelModal<?= (int)$row['id'] ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="POST" action="<?= e(BASE_URL) ?>/index.php?page=transactions-cancel">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <div class="modal-header">
                                <h5 class="modal-title fs-6 fw-bold">Batalkan Transaksi <?= e($row['transaction_code']) ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <label class="form-label small fw-semibold">Alasan Pembatalan / Koreksi</label>
                                <input type="text" name="reason" class="form-control" required placeholder="Contoh: Salah deteksi kamera / batal parkir">
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-sm btn-danger">Konfirmasi Batalkan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
