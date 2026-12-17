<?php
require __DIR__ . '/../layouts/header.php';
$flash = get_flash();
?>
<main class="p-3 p-md-4 flex-grow-1">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show"><?= e($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="row g-4">
        <section class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <header class="card-header bg-white py-3"><h2 class="h6 fw-bold mb-0">Pengaturan Kapasitas Parkir</h2></header>
                <div class="card-body">
                    <form method="POST" action="<?= e(BASE_URL) ?>/index.php?page=settings-capacity">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Area Parkir</label>
                            <input type="text" name="park_name" class="form-control" value="<?= e($setting['park_name'] ?? 'Janti Park') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Kapasitas Maksimal Kendaraan</label>
                            <input type="number" min="1" name="max_capacity" class="form-control" value="<?= (int)($setting['max_capacity'] ?? 100) ?>" required>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="overrideCheck" name="allow_over_capacity_by_admin" <?= !empty($setting['allow_over_capacity_by_admin']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="overrideCheck">Izinkan Admin mencatat masuk saat parkir penuh (Override)</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Simpan Kapasitas</button>
                    </form>
                </div>
            </div>
        </section>

        <section class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <header class="card-header bg-white py-3"><h2 class="h6 fw-bold mb-0">Tarif Parkir Flat per Kategori</h2></header>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table align-middle small">
                            <thead class="table-light">
                                <tr><th>Kategori</th><th>Tarif Flat (Rp)</th><th>Aktif</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rates as $rate): ?>
                                    <tr>
                                        <form method="POST" action="<?= e(BASE_URL) ?>/index.php?page=settings-rate">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$rate['id'] ?>">
                                            <td class="fw-semibold"><?= e($rate['display_name']) ?></td>
                                            <td><input type="number" step="500" min="0" name="flat_rate" class="form-control form-control-sm" value="<?= (int)$rate['flat_rate'] ?>" required></td>
                                            <td><input type="checkbox" name="is_active" class="form-check-input" <?= $rate['is_active'] ? 'checked' : '' ?>></td>
                                            <td><button class="btn btn-sm btn-success">Update</button></td>
                                        </form>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
