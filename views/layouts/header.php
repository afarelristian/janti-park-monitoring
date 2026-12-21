<?php
$user = current_user();
$initials = strtoupper(substr(trim($user['name'] ?? 'U'), 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Dashboard') ?> - <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css?v=<?= time() ?>" rel="stylesheet">
</head>
<body>
    <div class="app-wrapper d-flex">
        <?php require __DIR__ . '/sidebar.php'; ?>

        <div class="main-content flex-grow-1 d-flex flex-column min-vh-100">
            <header class="topbar navbar navbar-expand px-3 px-md-4 sticky-top">
                <button class="btn btn-outline-secondary btn-sm d-lg-none me-2" type="button" id="sidebarToggle" aria-label="Buka Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <span class="topbar-title mb-0"><?= e($pageTitle ?? 'Dashboard') ?></span>

                <div class="ms-auto d-flex align-items-center gap-2 gap-md-3">
                    <a href="<?= e(BASE_URL) ?>/index.php?page=transactions-entry" class="topbar-quick-add" title="Catat Kendaraan Masuk" aria-label="Catat Kendaraan Masuk">
                        <i class="bi bi-plus-lg"></i>
                    </a>

                    <div class="d-none d-sm-flex align-items-center gap-2 ps-2 border-start">
                        <span class="user-avatar-dot"><?= e($initials) ?></span>
                        <div class="lh-sm">
                            <div class="small fw-semibold text-dark"><?= e($user['name']) ?></div>
                            <div class="text-muted" style="font-size: 0.7rem;"><?= e(strtoupper($user['role'])) ?></div>
                        </div>
                    </div>

                    <a href="<?= e(BASE_URL) ?>/index.php?page=logout" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-box-arrow-right"></i> <span class="d-none d-sm-inline ms-1">Logout</span>
                    </a>
                </div>
            </header>
