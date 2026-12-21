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
    <div id="capacityAlert" class="alert alert-danger fw-semibold d-flex align-items-center <?= $summary['is_full'] ? '' : 'd-none' ?>" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
        <span>AREA PARKIR PENUH! Kendaraan baru diblokir kecuali dengan izin khusus Admin.</span>
    </div>

    <!-- Strip Ringkasan KPI & Status Perangkat -->
    <section aria-label="Ringkasan Statistik Hari Ini" class="kpi-strip mb-4">
        <article class="kpi-item">
            <div class="kpi-label"><i class="bi bi-box-arrow-in-right"></i> Masuk Hari Ini</div>
            <div class="kpi-value" id="statMasuk"><?= (int)$summary['masuk_hari_ini'] ?></div>
        </article>

        <article class="kpi-item">
            <div class="kpi-label"><i class="bi bi-box-arrow-right"></i> Keluar Hari Ini</div>
            <div class="kpi-value" id="statKeluar"><?= (int)$summary['keluar_hari_ini'] ?></div>
        </article>

        <article class="kpi-item">
            <div class="kpi-label"><i class="bi bi-car-front"></i> Sedang Parkir</div>
            <div class="kpi-value" id="statSedangParkir"><?= (int)$summary['sedang_parkir'] ?></div>
        </article>

        <article class="kpi-item">
            <div class="kpi-label"><i class="bi bi-grid"></i> Sisa Kapasitas</div>
            <div class="kpi-value" id="statSisaKapasitas"><?= (int)$summary['sisa_kapasitas'] ?></div>
            <div class="text-muted mt-1" style="font-size: 0.72rem;"><span id="statPersentase"><?= $summary['persentase'] ?></span>% terisi</div>
            <div class="progress mt-1" style="height: 4px; background-color: #EAECF0;">
                <div id="capacityBar" class="progress-bar <?= $summary['persentase'] >= 90 ? 'bg-danger' : 'bg-primary' ?>" style="width: <?= min(100, $summary['persentase']) ?>%; background-color: <?= $summary['persentase'] >= 90 ? '#D92D20' : '#3B4FE4' ?>;"></div>
            </div>
        </article>

        <article class="kpi-item">
            <div class="kpi-label"><i class="bi bi-cash-coin"></i> Pendapatan Hari Ini</div>
            <div class="kpi-value" id="statPendapatan"><?= e(format_rupiah($summary['pendapatan_hari_ini'])) ?></div>
        </article>

        <aside class="kpi-status-col">
            <div class="kpi-status-row">
                <span>Sistem AI:</span>
                <span class="d-none" id="aiStatusText"><?= $data['ai_status'] === 'online' ? 'Aktif (Online)' : 'Standby / Offline' ?></span>
                <span id="aiStatusBadge" class="badge <?= $data['ai_status'] === 'online' ? 'bg-success' : 'bg-secondary' ?>">
                    <?= strtoupper(e($data['ai_status'])) ?>
                </span>
            </div>
            <?php foreach ($data['cameras'] as $cam): ?>
                <div class="kpi-status-row">
                    <span>Kamera <?= e(ucfirst($cam['camera_role'])) ?>:</span>
                    <span id="camStatus-<?= e($cam['camera_role']) ?>" class="badge <?= $cam['live_status'] === 'online' ? 'bg-success' : 'bg-danger' ?>">
                        <?= strtoupper(e($cam['live_status'])) ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </aside>
    </section>

    <!-- Tabs: Aktivitas Terbaru & Grafik Statistik -->
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
        <ul class="nav jp-tabs flex-grow-1" id="dashboardTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-aktivitas" data-bs-toggle="tab" data-bs-target="#pane-aktivitas" type="button" role="tab">Aktivitas Terbaru</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-grafik" data-bs-toggle="tab" data-bs-target="#pane-grafik" type="button" role="tab">Grafik Statistik</button>
            </li>
        </ul>

        <div class="d-flex align-items-center gap-2">
            <small class="text-muted me-1">Update: <span id="lastUpdated"><?= e($data['updated_at']) ?></span></small>
            <a href="<?= e(BASE_URL) ?>/index.php?page=transactions-entry" class="btn btn-sm btn-primary px-3">
                <i class="bi bi-plus-lg me-1"></i> Catat Masuk
            </a>
        </div>
    </div>

    <div class="tab-content" id="dashboardTabsContent">
        <!-- Tab 1: Aktivitas Terbaru -->
        <div class="tab-pane fade show active" id="pane-aktivitas" role="tabpanel">
            <section class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3">Kode</th>
                                    <th>Kategori</th>
                                    <th>Masuk</th>
                                    <th>Status</th>
                                    <th class="pe-3">Bayar</th>
                                </tr>
                            </thead>
                            <tbody id="recentActivitiesBody">
                                <?php if (empty($data['recent_activities'])): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada aktivitas kendaraan.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($data['recent_activities'] as $row): ?>
                                        <tr>
                                            <td class="ps-3 fw-semibold text-dark"><?= e($row['transaction_code']) ?></td>
                                            <td><?= e(format_category($row['vehicle_category'])) ?></td>
                                            <td><?= e(date('H:i', strtotime($row['entry_time']))) ?></td>
                                            <td>
                                                <span class="badge <?= $row['status'] === 'sedang_parkir' ? 'bg-warning text-dark' : ($row['status'] === 'selesai' ? 'bg-success' : 'bg-secondary') ?>">
                                                    <?= e(str_replace('_', ' ', $row['status'])) ?>
                                                </span>
                                            </td>
                                            <td class="pe-3">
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
            </section>
        </div>

        <!-- Tab 2: Grafik Statistik -->
        <div class="tab-pane fade" id="pane-grafik" role="tabpanel">
            <div class="row g-3 mb-3">
                <article class="col-lg-8">
                    <div class="card h-100">
                        <header class="card-header py-3">
                            <h3 class="h6 fw-semibold mb-0">Kendaraan Masuk &amp; Keluar (7 Hari Terakhir)</h3>
                        </header>
                        <div class="card-body">
                            <canvas id="trafficChart" height="110"></canvas>
                        </div>
                    </div>
                </article>
                <article class="col-lg-4">
                    <div class="card h-100">
                        <header class="card-header py-3">
                            <h3 class="h6 fw-semibold mb-0">Kategori Kendaraan Hari Ini</h3>
                        </header>
                        <div class="card-body d-flex align-items-center justify-content-center">
                            <canvas id="categoryChart" height="220"></canvas>
                        </div>
                    </div>
                </article>
            </div>
            <div class="card">
                <header class="card-header py-3">
                    <h3 class="h6 fw-semibold mb-0">Pendapatan Parkir (7 Hari Terakhir)</h3>
                </header>
                <div class="card-body">
                    <canvas id="revenueChart" height="80"></canvas>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    window.DASHBOARD_CONFIG = {
        apiUrl: "<?= e(str_replace('/public', '', BASE_URL)) ?>/api/dashboard.php",
        initialData: <?= json_encode($data, JSON_UNESCAPED_UNICODE) ?>
    };
    document.getElementById('tab-grafik')?.addEventListener('shown.bs.tab', () => {
        window.dispatchEvent(new Event('resize'));
    });
</script>
<script src="<?= e(BASE_URL) ?>/assets/js/dashboard.js"></script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
