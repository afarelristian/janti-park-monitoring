<?php
$activeMenu = $activeMenu ?? 'dashboard';
$isAdmin = has_role('admin');
?>
<aside id="sidebar" class="sidebar bg-dark text-white d-flex flex-column p-3">
    <div class="d-flex align-items-center justify-content-between mb-4 px-2">
        <a href="<?= e(BASE_URL) ?>/index.php?page=dashboard" class="text-white text-decoration-none d-flex align-items-center gap-2">
            <i class="bi bi-p-square-fill fs-3 text-primary"></i>
            <div>
                <div class="fw-bold lh-1">Janti Park</div>
                <small class="text-white-50" style="font-size: 0.72rem;">Monitoring System</small>
            </div>
        </a>
        <button class="btn btn-sm btn-outline-light d-lg-none" id="sidebarClose" aria-label="Tutup Menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <nav aria-label="Navigasi Utama" class="flex-grow-1">
        <ul class="nav nav-pills flex-column gap-1">
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/index.php?page=dashboard" class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : 'text-white-50' ?>">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/index.php?page=camera" class="nav-link <?= $activeMenu === 'camera' ? 'active' : 'text-white-50' ?>">
                    <i class="bi bi-camera-video me-2"></i> Monitoring Kamera
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/index.php?page=transactions" class="nav-link <?= $activeMenu === 'transactions' ? 'active' : 'text-white-50' ?>">
                    <i class="bi bi-arrow-left-right me-2"></i> Transaksi Parkir
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/index.php?page=payments" class="nav-link <?= $activeMenu === 'payments' ? 'active' : 'text-white-50' ?>">
                    <i class="bi bi-cash-coin me-2"></i> Pembayaran
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/index.php?page=vehicles" class="nav-link <?= $activeMenu === 'vehicles' ? 'active' : 'text-white-50' ?>">
                    <i class="bi bi-car-front me-2"></i> Data Kendaraan
                </a>
            </li>

            <?php if ($isAdmin): ?>
                <li class="nav-header text-uppercase text-white-50 small mt-3 mb-1 px-2" style="font-size: 0.7rem;">Administrator</li>
                <li class="nav-item">
                    <a href="<?= e(BASE_URL) ?>/index.php?page=reports" class="nav-link <?= $activeMenu === 'reports' ? 'active' : 'text-white-50' ?>">
                        <i class="bi bi-file-earmark-bar-graph me-2"></i> Laporan
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= e(BASE_URL) ?>/index.php?page=settings" class="nav-link <?= $activeMenu === 'settings' ? 'active' : 'text-white-50' ?>">
                        <i class="bi bi-sliders me-2"></i> Tarif &amp; Kapasitas
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= e(BASE_URL) ?>/index.php?page=users" class="nav-link <?= $activeMenu === 'users' ? 'active' : 'text-white-50' ?>">
                        <i class="bi bi-people me-2"></i> Manajemen User
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>
