<?php
require __DIR__ . '/../layouts/header.php';
$flash = get_flash();
?>
<main class="p-3 p-md-4 flex-grow-1">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show"><?= e($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm">
        <header class="card-header bg-white py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Verifikasi Kendaraan Keluar (Sedang Parkir)</h2>
            <a href="<?= e(BASE_URL) ?>/index.php?page=transactions-entry" class="btn btn-sm btn-primary">+ Catat Masuk Manual</a>
        </header>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <input type="hidden" name="page" value="transactions-exit">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari ID transaksi atau nomor polisi..." value="<?= e($search) ?>">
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
                <div class="col-md-2"><button class="btn btn-outline-primary btn-sm w-100">Cari</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Transaksi</th>
                            <th>Kategori</th>
                            <th>Plat Nomor</th>
                            <th>Waktu Masuk</th>
                            <th>Durasi</th>
                            <th>Tarif</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($activeList)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada kendaraan yang sedang parkir.</td></tr>
                        <?php else: foreach ($activeList as $row):
                            $mins = max(0, (int)$row['duration_minutes']);
                            $durText = floor($mins / 60) . 'j ' . ($mins % 60) . 'm';
                        ?>
                            <tr>
                                <td class="fw-semibold"><?= e($row['transaction_code']) ?></td>
                                <td><span class="badge bg-info text-dark"><?= e(format_category($row['vehicle_category'])) ?></span></td>
                                <td><?= e($row['plate_number'] ?: '-') ?></td>
                                <td><?= e($row['entry_time']) ?></td>
                                <td><?= e($durText) ?></td>
                                <td class="fw-semibold text-success"><?= e(format_rupiah($row['rate_snapshot'])) ?></td>
                                <td class="text-end">
                                    <form method="POST" action="<?= e(BASE_URL) ?>/index.php?page=transactions-exit-process" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="transaction_id" value="<?= (int)$row['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-success">
                                            <i class="bi bi-check2-circle me-1"></i> Verifikasi &amp; Bayar
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
