<?php
require __DIR__ . '/../layouts/header.php';
$summary = $data['summary'];
$flash = get_flash();
?>

<main class="p-3 p-md-4 flex-grow-1">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <!-- Notifikasi Kapasitas Penuh -->
    <div id="capacityAlert" class="alert alert-danger fw-bold d-flex align-items-center <?= $summary['is_full'] ? '' : 'd-none' ?>" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-4 me-2"></i>
        <span>AREA PARKIR PENUH! Kendaraan baru diblokir kecuali dengan izin khusus Admin.</span>
    </div>

    <!-- Status Sistem AI & Kamera -->
    <section aria-label="Status Perangkat" class="row g-3 mb-4">
        <article class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <small class="text-muted d-block">Status Sistem AI</small>
                        <strong id="aiStatusText" class="<?= $data['ai_status'] === 'online' ? 'text-success' : 'text-secondary' ?>">
                            <?= $data['ai_status'] === 'online' ? 'Aktif (Online)' : 'Standby / Offline' ?>
                        </strong>
                    </div>
                    <span id="aiStatusBadge" class="badge <?= $data['ai_status'] === 'online' ? 'bg-success' : 'bg-secondary' ?>">
                        <?= strtoupper(e($data['ai_status'])) ?>
                    </span>
                </div>
            </div>
        </article>

        <?php foreach ($data['cameras'] as $cam): ?>
            <article class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <small class="text-muted d-block"><?= e($cam['name']) ?></small>
                            <strong><?= e(strtoupper($cam['source_type'])) ?></strong>
                        </div>
                        <span id="camStatus-<?= e($cam['camera_role']) ?>" class="badge <?= $cam['live_status'] === 'online' ? 'bg-success' : 'bg-danger' ?>">
                            <?= strtoupper(e($cam['live_status'])) ?>
                        </span>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <!-- 5 Kartu Statistik Utama -->
    <section aria-label="Ringkasan Statistik Hari Ini" class="row g-3 mb-4">
        <article class="col-sm-6 col-xl">
            <div class="card border-0 shadow-sm stat-card border-start border-4 border-primary h-100">
                <div class="card-body">
                    <small class="text-muted">Masuk Hari Ini</small>
                    <h2 class="h3 fw-bold mb-0 mt-1" id="statMasuk"><?= (int)$summary['masuk_hari_ini'] ?></h2>
                </div>
            </div>
        </article>
        <article class="col-sm-6 col-xl">
            <div class="card border-0 shadow-sm stat-card border-start border-4 border-info h-100">
                <div class="card-body">
                    <small class="text-muted">Keluar Hari Ini</small>
                    <h2 class="h3 fw-bold mb-0 mt-1" id="statKeluar"><?= (int)$summary['keluar_hari_ini'] ?></h2>
                </div>
            </div>
        </article>
        <article class="col-sm-6 col-xl">
            <div class="card border-0 shadow-sm stat-card border-start border-4 border-warning h-100">
                <div class="card-body">
                    <small class="text-muted">Sedang Parkir</small>
                    <h2 class="h3 fw-bold mb-0 mt-1" id="statSedangParkir"><?= (int)$summary['sedang_parkir'] ?></h2>
                </div>
            </div>
        </article>
        <article class="col-sm-6 col-xl">
            <div class="card border-0 shadow-sm stat-card border-start border-4 border-secondary h-100">
                <div class="card-body">
                    <small class="text-muted">Sisa Kapasitas (<span id="statPersentase"><?= $summary['persentase'] ?></span>% terisi)</small>
                    <h2 class="h3 fw-bold mb-0 mt-1" id="statSisaKapasitas"><?= (int)$summary['sisa_kapasitas'] ?></h2>
                    <div class="progress mt-2" style="height: 6px;">
                        <div id="capacityBar" class="progress-bar <?= $summary['persentase'] >= 90 ? 'bg-danger' : 'bg-primary' ?>" style="width: <?= min(100, $summary['persentase']) ?>%"></div>
                    </div>
                </div>
            </div>
        </article>
        <article class="col-sm-12 col-xl">
            <div class="card border-0 shadow-sm stat-card border-start border-4 border-success h-100">
                <div class="card-body">
                    <small class="text-muted">Pendapatan Hari Ini</small>
                    <h2 class="h4 fw-bold text-success mb-0 mt-1" id="statPendapatan"><?= e(format_rupiah($summary['pendapatan_hari_ini'])) ?></h2>
                </div>
            </div>
        </article>
    </section>

    <!-- Grafik Chart.js -->
    <section aria-label="Grafik Statistik Parkir" class="row g-3 mb-4">
        <article class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <header class="card-header bg-white border-0 pt-3 pb-0">
                    <h3 class="h6 fw-bold mb-0">Grafik Kendaraan Masuk &amp; Keluar (7 Hari Terakhir)</h3>
                </header>
                <div class="card-body">
                    <canvas id="trafficChart" height="110"></canvas>
                </div>
            </div>
        </article>
        <article class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <header class="card-header bg-white border-0 pt-3 pb-0">
                    <h3 class="h6 fw-bold mb-0">Kategori Kendaraan Hari Ini</h3>
                </header>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <canvas id="categoryChart" height="220"></canvas>
                </div>
            </div>
        </article>
    </section>

    <section aria-label="Grafik Pendapatan dan Aktivitas Terbaru" class="row g-3">
        <article class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <header class="card-header bg-white border-0 pt-3 pb-0">
                    <h3 class="h6 fw-bold mb-0">Grafik Pendapatan (7 Hari Terakhir)</h3>
                </header>
                <div class="card-body">
                    <canvas id="revenueChart" height="160"></canvas>
                </div>
            </div>
        </article>
        <article class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <header class="card-header bg-white border-0 pt-3 d-flex justify-content-between align-items-center">
                    <h3 class="h6 fw-bold mb-0">Aktivitas Kendaraan Terbaru</h3>
                    <small class="text-muted">Update: <span id="lastUpdated"><?= e($data['updated_at']) ?></span></small>
                </header>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode</th>
                                    <th>Kategori</th>
                                    <th>Masuk</th>
                                    <th>Status</th>
                                    <th>Bayar</th>
                                </tr>
                            </thead>
                            <tbody id="recentActivitiesBody">
                                <?php if (empty($data['recent_activities'])): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada aktivitas kendaraan.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($data['recent_activities'] as $row): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= e($row['transaction_code']) ?></td>
                                            <td><?= e(format_category($row['vehicle_category'])) ?></td>
                                            <td><?= e(date('H:i', strtotime($row['entry_time']))) ?></td>
                                            <td>
                                                <span class="badge <?= $row['status'] === 'sedang_parkir' ? 'bg-warning text-dark' : ($row['status'] === 'selesai' ? 'bg-success' : 'bg-secondary') ?>">
                                                    <?= e(str_replace('_', ' ', $row['status'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge <?= $row['payment_status'] === 'lunas' ? 'bg-success' : 'bg-danger' ?>">
                                                    <?= e(str_replace('_', ' ', $row['payment_status'])) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </article>
    </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    window.DASHBOARD_CONFIG = {
        apiUrl: "<?= e(str_replace('/public', '', BASE_URL)) ?>/api/dashboard.php",
        initialData: <?= json_encode($data, JSON_UNESCAPED_UNICODE) ?>
    };
</script>
<script src="<?= e(BASE_URL) ?>/assets/js/dashboard.js"></script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
