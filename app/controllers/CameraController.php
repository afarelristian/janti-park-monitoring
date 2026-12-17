<?php
// app/controllers/CameraController.php

require_once __DIR__ . '/../models/Camera.php';

class CameraController
{
    private PDO $pdo;
    private Camera $model;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->model = new Camera($pdo);
    }

    public function index(): void
    {
        $pageTitle = 'Monitoring Kamera';
        $activeMenu = 'camera';
        $cameras = $this->model->getAll();
        $aiApiKey = $this->pdo->query("SELECT ai_api_key FROM parking_settings LIMIT 1")->fetchColumn();

        require __DIR__ . '/../../views/camera/index.php';
    }

    public function updateConfig(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Permintaan tidak valid.');
            redirect('camera');
        }

        $id = (int)($_POST['id'] ?? 0);
        $sourceType = ($_POST['source_type'] ?? 'webcam') === 'rtsp' ? 'rtsp' : 'webcam';
        $direction = $_POST['count_direction'] ?? 'top_to_bottom';
        $allowedDir = ['top_to_bottom', 'bottom_to_top', 'left_to_right', 'right_to_left'];

        $this->model->updateConfig($id, [
            'name'            => trim($_POST['name'] ?? 'Kamera'),
            'source_type'     => $sourceType,
            'source_uri'      => trim($_POST['source_uri'] ?? '0'),
            'line_x1'         => (int)($_POST['line_x1'] ?? 0),
            'line_y1'         => (int)($_POST['line_y1'] ?? 300),
            'line_x2'         => (int)($_POST['line_x2'] ?? 640),
            'line_y2'         => (int)($_POST['line_y2'] ?? 300),
            'count_direction' => in_array($direction, $allowedDir, true) ? $direction : 'top_to_bottom',
            'is_active'       => isset($_POST['is_active']) ? 1 : 0,
        ]);

        log_activity($this->pdo, current_user()['id'], 'UPDATE_CAMERA', 'cameras', $id, "Memperbarui konfigurasi kamera ID {$id}");
        set_flash('success', 'Konfigurasi kamera & virtual counting line berhasil disimpan.');
        redirect('camera');
    }
}
