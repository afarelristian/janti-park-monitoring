<?php $user = current_user(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Dashboard') ?> - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="app-wrapper d-flex">
        <?php require __DIR__ . '/sidebar.php'; ?>

        <div class="main-content flex-grow-1 d-flex flex-column min-vh-100">
            <header class="topbar navbar navbar-expand bg-white border-bottom px-3 px-md-4 py-2 sticky-top">
                <button class="btn btn-outline-secondary d-lg-none me-2" type="button" id="sidebarToggle" aria-label="Buka Menu">
                    <i class="bi bi-list"></i>
                </button>
                <span class="navbar-brand fw-semibold fs-6 mb-0 text-dark"><?= e($pageTitle ?? 'Dashboard') ?></span>

                <div class="ms-auto d-flex align-items-center gap-3">
                    <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-2">
                        <i class="bi bi-person-badge me-1"></i>
                        <?= e($user['name']) ?> (<?= e(strtoupper($user['role'])) ?>)
                    </span>
                    <a href="<?= e(BASE_URL) ?>/index.php?page=logout" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-box-arrow-right"></i> <span class="d-none d-sm-inline">Logout</span>
                    </a>
                </div>
            </header>
