<?php
// public/index.php
require_once __DIR__ . '/../app/controllers/CameraController.php';
require_once __DIR__ . '/../app/controllers/ReportController.php';
require_once __DIR__ . '/../app/controllers/PaymentController.php';
require_once __DIR__ . '/../app/controllers/VehicleController.php';
require_once __DIR__ . '/../app/controllers/SettingController.php';
require_once __DIR__ . '/../app/controllers/UserController.php';
require_once __DIR__ . '/../app/controllers/TransactionController.php';
require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/csrf_helper.php';
require_once __DIR__ . '/../app/helpers/auth_helper.php';
require_once __DIR__ . '/../app/helpers/log_helper.php';
require_once __DIR__ . '/../app/helpers/format_helper.php';
require_once __DIR__ . '/../app/controllers/DashboardController.php';
require_once __DIR__ . '/../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';

$pdo = Database::getConnection();
$page = $_GET['page'] ?? 'login';

switch ($page) {
    case 'login':
        (new AuthController($pdo))->showLogin();
        break;

    case 'login-process':
        (new AuthController($pdo))->login();
        break;

    case 'logout':
        (new AuthController($pdo))->logout();
        break;

    case 'dashboard':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new DashboardController($pdo))->index();
        break;

    case 'settings-test':
        // Hanya Admin yang boleh masuk
        AuthMiddleware::requireRole(['admin']);
        echo '<h3>Halaman Khusus Admin</h3>';
        echo '<p>Akses diberikan karena Anda login sebagai Admin.</p>';
        echo '<a href="' . e(BASE_URL) . '/index.php?page=dashboard">Kembali</a>';
        break;

        case 'vehicles':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new VehicleController($pdo))->index();
        break;
    case 'vehicles-store':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new VehicleController($pdo))->store();
        break;
    case 'vehicles-update':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new VehicleController($pdo))->update();
        break;
    case 'vehicles-delete':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new VehicleController($pdo))->delete();
        break;

    case 'settings':
        AuthMiddleware::requireRole(['admin']);
        (new SettingController($pdo))->index();
        break;
    case 'settings-capacity':
        AuthMiddleware::requireRole(['admin']);
        (new SettingController($pdo))->updateCapacity();
        break;
    case 'settings-rate':
        AuthMiddleware::requireRole(['admin']);
        (new SettingController($pdo))->updateRate();
        break;

    case 'users':
        AuthMiddleware::requireRole(['admin']);
        (new UserController($pdo))->index();
        break;
    case 'users-store':
        AuthMiddleware::requireRole(['admin']);
        (new UserController($pdo))->store();
        break;
    case 'users-update':
        AuthMiddleware::requireRole(['admin']);
        (new UserController($pdo))->update();
        break;
    case 'users-delete':
        AuthMiddleware::requireRole(['admin']);
        (new UserController($pdo))->delete();
        break;

    case 'transactions':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new TransactionController($pdo))->index();
        break;
    case 'transactions-cancel':
        AuthMiddleware::requireRole(['admin']);
        (new TransactionController($pdo))->cancel();
        break;

        case 'transactions-entry':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new TransactionController($pdo))->entryForm();
        break;
    case 'transactions-entry-store':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new TransactionController($pdo))->storeManualEntry();
        break;
    case 'transactions-exit':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new TransactionController($pdo))->exitList();
        break;
    case 'transactions-exit-process':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new TransactionController($pdo))->processExit();
        break;

    case 'payments':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new PaymentController($pdo))->index();
        break;
    case 'payments-confirm':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new PaymentController($pdo))->confirm();
        break;
    case 'payments-receipt':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new PaymentController($pdo))->receipt();
        break;

    case 'reports':
        AuthMiddleware::requireRole(['admin']);
        (new ReportController($pdo))->index();
        break;

    case 'camera':
        AuthMiddleware::requireRole(['admin', 'penjaga']);
        (new CameraController($pdo))->index();
        break;
    case 'camera-update':
        AuthMiddleware::requireRole(['admin']);
        (new CameraController($pdo))->updateConfig();
        break;

    default:
        http_response_code(404);
        echo '404 - Halaman tidak ditemukan.';
        break;
}

