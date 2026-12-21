<?php
// api/vehicle-detection.php

require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/log_helper.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$pdo = Database::getConnection();

// 1. Autentikasi API Key
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
$storedKey = $pdo->query("SELECT ai_api_key FROM parking_settings LIMIT 1")->fetchColumn();

if (!$storedKey || !hash_equals((string)$storedKey, $apiKey)) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: API Key tidak valid']);
    exit;
}

// 2. Validasi Payload JSON
$input = json_decode(file_get_contents('php://input'), true);
$cameraRole = $input['camera_role'] ?? '';
$trackingId = trim((string)($input['tracking_id'] ?? ''));
$category = $input['vehicle_category'] ?? '';
$confidence = (float)($input['confidence'] ?? 0);
$rawPlate = strtoupper(trim((string)($input['plate_number'] ?? '')));
$plateNumber = ($rawPlate !== '') ? substr($rawPlate, 0, 20) : null;


$allowedCategories = ['motor', 'mobil', 'kereta_kelinci', 'mini_bus'];

if (!in_array($cameraRole, ['masuk', 'keluar'], true)
    || $trackingId === ''
    || !in_array($category, $allowedCategories, true)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Data deteksi tidak lengkap atau tidak valid']);
    exit;
}

// 3. Ambil data kamera
$stmtCam = $pdo->prepare("SELECT id, name FROM cameras WHERE camera_role = :role LIMIT 1");
$stmtCam->execute([':role' => $cameraRole]);
$camera = $stmtCam->fetch();

if (!$camera) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Kamera tidak ditemukan']);
    exit;
}
$cameraId = (int)$camera['id'];

// 4. Cek anti-duplikasi (kamera + tracking_id + event_type)
$stmtDup = $pdo->prepare(
    "SELECT id FROM vehicle_detections
     WHERE camera_id = :cam_id AND tracking_id = :track_id AND event_type = :event LIMIT 1"
);
$stmtDup->execute([
    ':cam_id'   => $cameraId,
    ':track_id' => $trackingId,
    ':event'    => $cameraRole,
]);
if ($stmtDup->fetch()) {
    echo json_encode([
        'status'  => 'duplicate',
        'message' => 'Kendaraan dengan Tracking ID ini sudah dihitung sebelumnya.',
    ]);
    exit;
}

// 5. Proses berdasarkan arah kamera
if ($cameraRole === 'masuk') {
    $pdo->beginTransaction();
    try {
        // Cek kapasitas parkir
        $maxCap = (int)$pdo->query("SELECT max_capacity FROM parking_settings LIMIT 1")->fetchColumn();
        $currentCount = (int)$pdo->query(
            "SELECT COUNT(*) FROM parking_transactions WHERE status = 'sedang_parkir'"
        )->fetchColumn();

        if ($maxCap > 0 && $currentCount >= $maxCap) {
            // Tetap catat deteksi namun is_processed = 0 (tidak membuat transaksi)
            $pdo->prepare(
                "INSERT INTO vehicle_detections
                 (camera_id, transaction_id, tracking_id, event_type, vehicle_category, confidence, crossed_line, is_processed, detected_at)
                 VALUES (:cam_id, NULL, :track_id, 'masuk', :cat, :conf, 1, 0, NOW())"
            )->execute([
                ':cam_id'   => $cameraId,
                ':track_id' => $trackingId,
                ':cat'      => $category,
                ':conf'     => $confidence,
            ]);
            $pdo->commit();

            echo json_encode([
                'status'  => 'blocked',
                'message' => 'AREA PARKIR PENUH. Transaksi masuk tidak dibuat.',
            ]);
            exit;
        }

        // Ambil tarif flat aktif untuk snapshot
        $stmtRate = $pdo->prepare(
            "SELECT id, flat_rate FROM parking_rates WHERE vehicle_category = :cat AND is_active = 1 LIMIT 1"
        );
        $stmtRate->execute([':cat' => $category]);
        $rate = $stmtRate->fetch();

        if (!$rate) {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode(['status' => 'error', 'message' => 'Tarif untuk kategori ini belum aktif']);
            exit;
        }

        $trxCode = 'JP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

                $vehicleId = null;
        if ($plateNumber !== null) {
            $stmtVeh = $pdo->prepare("SELECT id FROM vehicles WHERE plate_number = :plate LIMIT 1");
            $stmtVeh->execute([':plate' => $plateNumber]);
            $veh = $stmtVeh->fetch();
            if ($veh) {
                $vehicleId = (int)$veh['id'];
            }
        }

        $stmtTrx = $pdo->prepare(
            "INSERT INTO parking_transactions
             (transaction_code, vehicle_id, rate_id, vehicle_category, plate_number, rate_snapshot, entry_source, entry_camera_id, entry_time, status)
             VALUES (:code, :vehicle_id, :rate_id, :cat, :plate, :rate_snapshot, 'ai_camera', :cam_id, NOW(), 'sedang_parkir')"
        );
        $stmtTrx->execute([
            ':code'          => $trxCode,
            ':vehicle_id'    => $vehicleId,
            ':rate_id'       => (int)$rate['id'],
            ':cat'           => $category,
            ':plate'         => $plateNumber,
            ':rate_snapshot' => (float)$rate['flat_rate'],
            ':cam_id'        => $cameraId,
        ]);

        $trxId = (int)$pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO vehicle_detections
             (camera_id, transaction_id, tracking_id, event_type, vehicle_category, confidence, crossed_line, is_processed, detected_at)
             VALUES (:cam_id, :trx_id, :track_id, 'masuk', :cat, :conf, 1, 1, NOW())"
        )->execute([
            ':cam_id'   => $cameraId,
            ':trx_id'   => $trxId,
            ':track_id' => $trackingId,
            ':cat'      => $category,
            ':conf'     => $confidence,
        ]);

        log_activity(
            $pdo,
            null,
            'AI_ENTRY',
            'parking_transactions',
            $trxId,
            "AI Kamera Masuk mencatat {$trxCode} ({$category}, Track ID: {$trackingId})"
        );

        $pdo->commit();
        echo json_encode([
            'status'           => 'ok',
            'action'           => 'entry_created',
            'transaction_code' => $trxCode,
            'vehicle_category' => $category,
            'rate'             => (float)$rate['flat_rate'],
        ]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Gagal memproses deteksi masuk.']);
    }
    exit;
}

// cameraRole === 'keluar'
// Tidak menutup transaksi otomatis; cari kandidat transaksi aktif tertua untuk diverifikasi penjaga
try {
    $candidate = null;
    if ($plateNumber !== null) {
        $stmtPlateMatch = $pdo->prepare(
            "SELECT id, transaction_code, plate_number, entry_time
             FROM parking_transactions
             WHERE status = 'sedang_parkir' AND plate_number = :plate
             ORDER BY entry_time ASC
             LIMIT 1"
        );
        $stmtPlateMatch->execute([':plate' => $plateNumber]);
        $candidate = $stmtPlateMatch->fetch() ?: null;
    }

    // Fallback jika plat tidak terbaca / belum cocok: cari kategori sama tertua (FIFO)
    if (!$candidate) {
        $stmtMatch = $pdo->prepare(
            "SELECT id, transaction_code, plate_number, entry_time
             FROM parking_transactions
             WHERE status = 'sedang_parkir' AND vehicle_category = :cat
             ORDER BY entry_time ASC
             LIMIT 1"
        );
        $stmtMatch->execute([':cat' => $category]);
        $candidate = $stmtMatch->fetch() ?: null;
    }


    $candidateId = $candidate ? (int)$candidate['id'] : null;

    $pdo->prepare(
        "INSERT INTO vehicle_detections
         (camera_id, transaction_id, tracking_id, event_type, vehicle_category, confidence, crossed_line, is_processed, detected_at)
         VALUES (:cam_id, :trx_id, :track_id, 'keluar', :cat, :conf, 1, 0, NOW())"
    )->execute([
        ':cam_id'   => $cameraId,
        ':trx_id'   => $candidateId,
        ':track_id' => $trackingId,
        ':cat'      => $category,
        ':conf'     => $confidence,
    ]);

    log_activity(
        $pdo,
        null,
        'AI_EXIT_DETECTED',
        'vehicle_detections',
        $candidateId,
        "AI Kamera Keluar mendeteksi {$category} (Track ID: {$trackingId}). Menunggu verifikasi penjaga."
    );

    echo json_encode([
        'status'                => 'ok',
        'action'                => 'exit_detected',
        'needs_verification'    => true,
        'suggested_transaction' => $candidate ?: null,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal mencatat deteksi keluar.']);
}
