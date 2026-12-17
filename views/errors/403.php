<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Akses Ditolak - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
    <main class="text-center p-4">
        <h1 class="display-4 fw-bold text-danger">403</h1>
        <h2 class="h5 mb-3">Akses Ditolak</h2>
        <p class="text-muted mb-4">Role akun Anda tidak memiliki izin untuk mengakses halaman ini.</p>
        <a href="<?= e(BASE_URL) ?>/index.php?page=dashboard" class="btn btn-primary">Kembali ke Dashboard</a>
    </main>
</body>
</html>
