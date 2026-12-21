<?php
$activeMenu = $activeMenu ?? 'dashboard';
$isAdmin = has_role('admin');
?>
<aside id="sidebar" class="sidebar d-flex flex-column p-3">
    <div class="d-flex align-items-center justify-content-between mb-3 px-1">
        <a href="<?= e(BASE_URL) ?>/index.php?page=dashboard" class="text-decoration-none d-flex align-items-center gap-2">
            <span class="sidebar-brand-icon">
                <i class="bi bi-p-square"></i>
            </span>
            <span class="fw-bold fs-6 text-dark">Janti Park</span>
        </a>
        <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarClose" aria-label="Tutup Menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="sidebar-context-card mb-3">
        <div class="fw-semibold small text-dark lh-sm">Janti Park</div>
        <div class="text-muted d-flex align-items-center gap-1 mt-1" style="font-size: 0.72rem;">
            <i class="bi bi-geo-alt"></i> Area Parkir Utama
        </div>
    </div>

    <nav aria-label="Navigasi Utama" class="flex-grow-1">
        <ul class="nav flex-column gap-1">
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/index.php?page=dashboard" class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                    <i class="bi bi-house-door"></i> Dashboard
                </a>
            </li>

            <li class="nav-header text-uppercase">Operasional</li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/index.php?page=camera" class="nav-link <?= $activeMenu === 'camera' ? 'active' : '' ?>">
                    <i class="bi bi-camera-video"></i> Monitoring Kamera
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/index.php?page=transactions" class="nav-link <?= $activeMenu === 'transactions' ? 'active' : '' ?>">
                    <i class="bi bi-ticket-perforated"></i> Transaksi Parkir
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/index.php?page=payments" class="nav-link <?= $activeMenu === 'payments' ? 'active' : '' ?>">
                    <i class="bi bi-credit-card"></i> Pembayaran
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/index.php?page=vehicles" class="nav-link <?= $activeMenu === 'vehicles' ? 'active' : '' ?>">
                    <i class="bi bi-car-front"></i> Data Kendaraan
                </a>
            </li>

            <?php if ($isAdmin): ?>
                <li class="nav-header text-uppercase">Administrator</li>
                <li class="nav-item">
                    <a href="<?= e(BASE_URL) ?>/index.php?page=reports" class="nav-link <?= $activeMenu === 'reports' ? 'active' : '' ?>">
                        <i class="bi bi-bar-chart-line"></i> Laporan
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= e(BASE_URL) ?>/index.php?page=settings" class="nav-link <?= $activeMenu === 'settings' ? 'active' : '' ?>">
                        <i class="bi bi-sliders"></i> Tarif &amp; Kapasitas
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= e(BASE_URL) ?>/index.php?page=users" class="nav-link <?= $activeMenu === 'users' ? 'active' : '' ?>">
                        <i class="bi bi-people"></i> Manajemen User
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>
