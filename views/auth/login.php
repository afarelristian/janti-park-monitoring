<?php $flash = get_flash(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background-color: #F8F9FC !important;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .login-card {
            max-width: 400px;
            width: 100%;
            background: #FFFFFF;
            border: 1px solid #EAECF0;
            border-radius: 16px;
            padding: 2.25rem;
        }
    </style>
</head>
<body>
    <main>
        <section class="login-card" aria-labelledby="login-heading">
            <header class="text-center mb-4">
                <div class="sidebar-brand-icon mx-auto mb-3" style="width: 48px; height: 48px; border-radius: 12px; font-size: 1.4rem;">
                    <i class="bi bi-p-square"></i>
                </div>
                <h1 id="login-heading" class="h4 fw-bold text-dark mb-1">Janti Park</h1>
                <p class="text-muted small mb-0">Vehicle Monitoring &amp; Parking System</p>
            </header>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show small" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>

            <form action="<?= e(BASE_URL) ?>/index.php?page=login-process" method="POST" autocomplete="off">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="username" class="form-label fw-medium small text-secondary">Username</label>
                    <input type="text" class="form-control py-2" id="username" name="username" placeholder="Masukkan username" required autofocus>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-medium small text-secondary">Password</label>
                    <input type="password" class="form-control py-2" id="password" name="password" placeholder="Masukkan password" required>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    Masuk ke Sistem
                </button>
            </form>
        </section>
    </main>

    <footer class="text-center text-muted py-3 small">
        &copy; <?= date('Y') ?> Janti Park Vehicle Monitoring System
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
