<?php
require __DIR__ . '/../layouts/header.php';
$flash = get_flash();
$isAdmin = has_role('admin');
?>
<main class="p-3 p-md-4 flex-grow-1">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show"><?= e($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <div class="alert alert-info small d-flex flex-wrap gap-2 justify-content-between align-items-center mb-4">
        <div>
            <strong>Mode Kamera AI:</strong> Pastikan service Python lokal sudah dijalankan (<code>python python-ai/camera_test.py</code>) agar live stream webcam/RTSP tampil.
        </div>
        <a href="<?= e(BASE_URL) ?>/index.php?page=transactions-entry" class="btn btn-sm btn-primary">
            <i class="bi bi-pencil-square me-1"></i> Pencatatan Manual (Cadangan)
        </a>
    </div>

    <div class="row g-4">
        <?php foreach ($cameras as $cam):
            $isOnline = ($cam['live_status'] === 'online');
            $streamUrl = 'http://127.0.0.1:5000/video_feed/' . e($cam['camera_role']);
        ?>
            <section class="col-lg-6">
                <article class="card border-0 shadow-sm h-100">
                    <header class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="h6 fw-bold mb-0"><?= e($cam['name']) ?></h2>
                            <small class="text-muted">Sumber: <?= strtoupper(e($cam['source_type'])) ?> (<code><?= e($cam['source_uri']) ?></code>)</small>
                        </div>
                        <span class="badge <?= $isOnline ? 'bg-success' : 'bg-danger' ?>">
                            <?= $isOnline ? 'ONLINE' : 'TERPUTUS / OFFLINE' ?>
                        </span>
                    </header>

                    <div class="card-body">
                        <!-- Area Preview Stream MJPEG -->
                        <div class="bg-dark rounded overflow-hidden text-center position-relative mb-3" style="min-height: 260px;">
                            <img src="<?= e($streamUrl) ?>"
                                 alt="Stream <?= e($cam['name']) ?>"
                                 class="img-fluid w-100"
                                 onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');">
                            <div class="d-none text-white-50 p-5">
                                <i class="bi bi-camera-video-off fs-1 d-block mb-2"></i>
                                <div class="small">Kamera <?= e($cam['camera_role']) ?> belum terhubung / service Python belum berjalan.</div>
                            </div>
                        </div>

                        <div class="small text-muted mb-3">
                            Heartbeat terakhir: <strong><?= e($cam['last_heartbeat_at'] ?: 'Belum pernah') ?></strong><br>
                            Garis hitung: (<?= (int)$cam['line_x1'] ?>, <?= (int)$cam['line_y1'] ?>) &rarr; (<?= (int)$cam['line_x2'] ?>, <?= (int)$cam['line_y2'] ?>) | Arah: <code><?= e($cam['count_direction']) ?></code>
                        </div>

                        <?php if ($isAdmin): ?>
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#configCam<?= (int)$cam['id'] ?>">
                                <i class="bi bi-gear me-1"></i> Atur Kamera &amp; Garis Hitung
                            </button>

                            <div class="collapse mt-3" id="configCam<?= (int)$cam['id'] ?>">
                                <form method="POST" action="<?= e(BASE_URL) ?>/index.php?page=camera-update" class="p-3 bg-light rounded border small">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$cam['id'] ?>">
                                    <div class="mb-2">
                                        <label class="form-label mb-1">Nama Kamera</label>
                                        <input type="text" name="name" class="form-control form-control-sm" value="<?= e($cam['name']) ?>" required>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-4">
                                            <label class="form-label mb-1">Tipe</label>
                                            <select name="source_type" class="form-select form-select-sm">
                                                <option value="webcam" <?= $cam['source_type'] === 'webcam' ? 'selected' : '' ?>>Webcam</option>
                                                <option value="rtsp" <?= $cam['source_type'] === 'rtsp' ? 'selected' : '' ?>>RTSP</option>
                                            </select>
                                        </div>
                                        <div class="col-8">
                                            <label class="form-label mb-1">Index Webcam / URL RTSP</label>
                                            <input type="text" name="source_uri" class="form-control form-control-sm" value="<?= e($cam['source_uri']) ?>" required>
                                        </div>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-3"><label class="form-label mb-1">X1</label><input type="number" name="line_x1" class="form-control form-control-sm" value="<?= (int)$cam['line_x1'] ?>"></div>
                                        <div class="col-3"><label class="form-label mb-1">Y1</label><input type="number" name="line_y1" class="form-control form-control-sm" value="<?= (int)$cam['line_y1'] ?>"></div>
                                        <div class="col-3"><label class="form-label mb-1">X2</label><input type="number" name="line_x2" class="form-control form-control-sm" value="<?= (int)$cam['line_x2'] ?>"></div>
                                        <div class="col-3"><label class="form-label mb-1">Y2</label><input type="number" name="line_y2" class="form-control form-control-sm" value="<?= (int)$cam['line_y2'] ?>"></div>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label mb-1">Arah Perhitungan</label>
                                        <select name="count_direction" class="form-select form-select-sm">
                                            <option value="top_to_bottom" <?= $cam['count_direction'] === 'top_to_bottom' ? 'selected' : '' ?>>Atas ke Bawah</option>
                                            <option value="bottom_to_top" <?= $cam['count_direction'] === 'bottom_to_top' ? 'selected' : '' ?>>Bawah ke Atas</option>
                                            <option value="left_to_right" <?= $cam['count_direction'] === 'left_to_right' ? 'selected' : '' ?>>Kiri ke Kanan</option>
                                            <option value="right_to_left" <?= $cam['count_direction'] === 'right_to_left' ? 'selected' : '' ?>>Kanan ke Kiri</option>
                                        </select>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input type="checkbox" name="is_active" class="form-check-input" id="actCam<?= (int)$cam['id'] ?>" <?= $cam['is_active'] ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="actCam<?= (int)$cam['id'] ?>">Aktifkan Kamera</label>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-primary">Simpan Konfigurasi</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            </section>
        <?php endforeach; ?>
    </div>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
