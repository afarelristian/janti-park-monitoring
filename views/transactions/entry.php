<?php
require __DIR__ . '/../layouts/header.php';
$flash = get_flash();
$canOverride = has_role('admin') && $capacity['allow_override'];
?>
<main class="p-3 p-md-4 flex-grow-1">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show"><?= e($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if ($capacity['is_full']): ?>
        <div class="alert alert-danger fw-bold d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill fs-4 me-2"></i>
            <span>AREA PARKIR PENUH (<?= (int)$capacity['current_count'] ?> / <?= (int)$capacity['max_capacity'] ?>).</span>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <section class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <header class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0">Form Pencatatan Kendaraan Masuk (Manual)</h2>
                    <a href="<?= e(BASE_URL) ?>/index.php?page=transactions" class="btn btn-sm btn-outline-secondary">Kembali</a>
                </header>
                <div class="card-body">
                    <form method="POST" action="<?= e(BASE_URL) ?>/index.php?page=transactions-entry-store">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Kategori Kendaraan</label>
                            <div class="row g-2">
                                <?php foreach ($rates as $idx => $rate): ?>
                                    <div class="col-6">
                                        <input type="radio" class="btn-check" name="vehicle_category" id="cat_<?= e($rate['vehicle_category']) ?>" value="<?= e($rate['vehicle_category']) ?>" <?= $idx === 0 ? 'checked' : '' ?> required>
                                        <label class="btn btn-outline-primary w-100 py-3 text-start" for="cat_<?= e($rate['vehicle_category']) ?>">
                                            <div class="fw-bold"><?= e($rate['display_name']) ?></div>
                                            <small><?= e(format_rupiah($rate['flat_rate'])) ?></small>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="plate_number" class="form-label fw-semibold small">Nomor Polisi (Opsional)</label>
                            <input type="text" id="plate_number" name="plate_number" class="form-control text-uppercase" placeholder="Contoh: AD 1234 XY">
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label fw-semibold small">Catatan (Opsional)</label>
                            <input type="text" id="notes" name="notes" class="form-control" placeholder="Contoh: Kamera gangguan / rombongan">
                        </div>

                        <?php if ($capacity['is_full'] && $canOverride): ?>
                            <div class="form-check mb-3 p-3 bg-warning bg-opacity-10 border border-warning rounded">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="capacity_override" id="capacity_override" required>
                                <label class="form-check-label small fw-semibold" for="capacity_override">
                                    Izin Khusus Admin: Tetap catat masuk meskipun area parkir penuh
                                </label>
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" <?= ($capacity['is_full'] && !$canOverride) ? 'disabled' : '' ?>>
                            <i class="bi bi-box-arrow-in-right me-1"></i> Catat Kendaraan Masuk
                        </button>
                    </form>
                </div>
            </div>
        </section>

        <aside class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <header class="card-header bg-white py-3"><h3 class="h6 fw-bold mb-0">Status Kapasitas Saat Ini</h3></header>
                <div class="card-body">
                    <ul class="list-group list-group-flush small">
                        <li class="list-group-item d-flex justify-content-between px-0"><span>Kapasitas Maksimal</span><strong><?= (int)$capacity['max_capacity'] ?></strong></li>
                        <li class="list-group-item d-flex justify-content-between px-0"><span>Kendaraan Saat Ini</span><strong><?= (int)$capacity['current_count'] ?></strong></li>
                        <li class="list-group-item d-flex justify-content-between px-0"><span>Sisa Kapasitas</span><strong class="<?= $capacity['is_full'] ? 'text-danger' : 'text-success' ?>"><?= (int)$capacity['remaining'] ?></strong></li>
                    </ul>
                    <a href="<?= e(BASE_URL) ?>/index.php?page=transactions-exit" class="btn btn-outline-success w-100 mt-3">
                        <i class="bi bi-box-arrow-right me-1"></i> Ke Halaman Kendaraan Keluar
                    </a>
                </div>
            </div>
        </aside>
    </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
