<?php
// api/camera-status.php

require_once __DIR__ . '/../app/config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$pdo = Database::getConnection();

// Validasi API Key dari header X-API-Key
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
$storedKey = $pdo->query("SELECT ai_api_key FROM parking_settings LIMIT 1")->fetchColumn();

if (!$storedKey || !hash_equals((string)$storedKey, $apiKey)) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized: API Key tidak valid']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$role = $input['camera_role'] ?? '';
$status = $input['status'] ?? 'offline';

if (!in_array($role, ['masuk', 'keluar'], true) || !in_array($status, ['online', 'offline', 'error'], true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Parameter camera_role atau status tidak valid']);
    exit;
}

$stmt = $pdo->prepare(
    "UPDATE cameras
     SET connection_status = :status,
         last_heartbeat_at = CASE WHEN :status_check = 'online' THEN NOW() ELSE last_heartbeat_at END
     WHERE camera_role = :role"
);
$stmt->execute([
    ':status'       => $status,
    ':status_check' => $status,
    ':role'         => $role,
]);

echo json_encode(['status' => 'ok', 'camera_role' => $role, 'connection_status' => $status]);
