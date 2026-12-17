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
        <header class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Manajemen Pengguna</h2>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="bi bi-person-plus me-1"></i> Tambah User
            </button>
        </header>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <input type="hidden" name="page" value="users">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari nama atau username..." value="<?= e($search) ?>">
                </div>
                <div class="col-md-3">
                    <select name="role" class="form-select form-select-sm">
                        <option value="">Semua Role</option>
                        <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="penjaga" <?= $role === 'penjaga' ? 'selected' : '' ?>>Penjaga</option>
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
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Login Terakhir</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($row['name']) ?></td>
                                <td><?= e($row['username']) ?></td>
                                <td><span class="badge <?= $row['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>"><?= strtoupper(e($row['role'])) ?></span></td>
                                <td><span class="badge <?= $row['is_active'] ? 'bg-success' : 'bg-danger' ?>"><?= $row['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
                                <td><?= e($row['last_login_at'] ?: '-') ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editUserModal<?= (int)$row['id'] ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <?php if ((int)$row['id'] !== current_user()['id']): ?>
                                        <form method="POST" action="<?= e(BASE_URL) ?>/index.php?page=users-delete" class="d-inline" onsubmit="return confirm('Hapus user ini?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Modal Edit User (Wajib di luar <table>) -->
    <?php foreach ($rows as $row): ?>
        <div class="modal fade" id="editUserModal<?= (int)$row['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="<?= e(BASE_URL) ?>/index.php?page=users-update">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                        <div class="modal-header">
                            <h5 class="modal-title fs-6 fw-bold">Edit User</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Lengkap</label>
                                <input type="text" name="name" class="form-control" value="<?= e($row['name']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Username</label>
                                <input type="text" name="username" class="form-control" value="<?= e($row['username']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Password Baru (kosongkan jika tidak diubah)</label>
                                <input type="password" name="password" class="form-control">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Role</label>
                                <select name="role" class="form-select">
                                    <option value="penjaga" <?= $row['role'] === 'penjaga' ? 'selected' : '' ?>>Penjaga</option>
                                    <option value="admin" <?= $row['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                </select>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" name="is_active" class="form-check-input" id="active<?= (int)$row['id'] ?>" <?= $row['is_active'] ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="active<?= (int)$row['id'] ?>">Akun Aktif</label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Modal Tambah User -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="<?= e(BASE_URL) ?>/index.php?page=users-store">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h5 class="modal-title fs-6 fw-bold">Tambah User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password (min 6 karakter)</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Role</label>
                            <select name="role" class="form-select">
                                <option value="penjaga">Penjaga</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" name="is_active" class="form-check-input" id="activeNew" checked>
                            <label class="form-check-label small" for="activeNew">Akun Aktif</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
