<?php
require __DIR__ . '/../layouts/header.php';
$flash = get_flash();
$rows = $result['rows'];
?>
<main class="p-3 p-md-4 flex-grow-1">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show"><?= e($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm">
        <header class="card-header bg-white py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Daftar Data Kendaraan</h2>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addVehicleModal">
                <i class="bi bi-plus-lg me-1"></i> Tambah Kendaraan
            </button>
        </header>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <input type="hidden" name="page" value="vehicles">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari nomor polisi atau nama pemilik..." value="<?= e($search) ?>">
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
                <div class="col-md-2">
                    <button class="btn btn-outline-primary btn-sm w-100">Filter</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>No. Polisi</th>
                            <th>Kategori</th>
                            <th>Pemilik</th>
                            <th>Catatan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data kendaraan.</td></tr>
                        <?php else: foreach ($rows as $row): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($row['plate_number'] ?: '-') ?></td>
                                <td><span class="badge bg-info text-dark"><?= e(format_category($row['vehicle_category'])) ?></span></td>
                                <td><?= e($row['owner_name'] ?: '-') ?></td>
                                <td><?= e($row['notes'] ?: '-') ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editVehicleModal<?= (int)$row['id'] ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" action="<?= e(BASE_URL) ?>/index.php?page=vehicles-delete" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus kendaraan ini?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>

                            <div class="modal fade" id="editVehicleModal<?= (int)$row['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="POST" action="<?= e(BASE_URL) ?>/index.php?page=vehicles-update" class="modal-content">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                        <div class="modal-header"><h5 class="modal-title">Edit Kendaraan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <div class="modal-body">
                                            <div class="mb-3"><label class="form-label small">Nomor Polisi</label><input type="text" name="plate_number" class="form-control" value="<?= e($row['plate_number']) ?>"></div>
                                            <div class="mb-3"><label class="form-label small">Kategori</label>
                                                <select name="vehicle_category" class="form-select" required>
                                                    <?php foreach (['motor', 'mobil', 'kereta_kelinci', 'mini_bus'] as $cat): ?>
                                                        <option value="<?= $cat ?>" <?= $row['vehicle_category'] === $cat ? 'selected' : '' ?>><?= e(format_category($cat)) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="mb-3"><label class="form-label small">Nama Pemilik</label><input type="text" name="owner_name" class="form-control" value="<?= e($row['owner_name']) ?>"></div>
                                            <div class="mb-3"><label class="form-label small">Catatan</label><input type="text" name="notes" class="form-control" value="<?= e($row['notes']) ?>"></div>
                                        </div>
                                        <div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button></div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <nav aria-label="Pagination">
                <ul class="pagination pagination-sm justify-content-end mb-0">
                    <?php for ($i = 1; $i <= $result['totalPages']; $i++): ?>
                        <li class="page-item <?= $i === $result['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(BASE_URL) ?>/index.php?page=vehicles&p=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    </section>

    <!-- Modal Tambah -->
    <div class="modal fade" id="addVehicleModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="<?= e(BASE_URL) ?>/index.php?page=vehicles-store" class="modal-content">
                <?= csrf_field() ?>
                <div class="modal-header"><h5 class="modal-title">Tambah Kendaraan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label small">Nomor Polisi (Opsional)</label><input type="text" name="plate_number" class="form-control" placeholder="AD 1234 XY"></div>
                    <div class="mb-3"><label class="form-label small">Kategori</label>
                        <select name="vehicle_category" class="form-select" required>
                            <option value="motor">Motor</option>
                            <option value="mobil">Mobil</option>
                            <option value="kereta_kelinci">Kereta Kelinci</option>
                            <option value="mini_bus">Mini Bus</option>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label small">Nama Pemilik</label><input type="text" name="owner_name" class="form-control"></div>
                    <div class="mb-3"><label class="form-label small">Catatan</label><input type="text" name="notes" class="form-control"></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button></div>
            </form>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
