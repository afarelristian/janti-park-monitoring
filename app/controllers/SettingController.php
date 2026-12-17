<?php
// app/controllers/SettingController.php

require_once __DIR__ . '/../models/ParkingSetting.php';
require_once __DIR__ . '/../models/ParkingRate.php';

class SettingController
{
    private PDO $pdo;
    private ParkingSetting $settingModel;
    private ParkingRate $rateModel;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->settingModel = new ParkingSetting($pdo);
        $this->rateModel = new ParkingRate($pdo);
    }

    public function index(): void
    {
        $pageTitle = 'Tarif & Kapasitas Parkir';
        $activeMenu = 'settings';
        $setting = $this->settingModel->get();
        $rates = $this->rateModel->getAll();

        require __DIR__ . '/../../views/settings/index.php';
    }

    public function updateCapacity(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Permintaan tidak valid.');
            redirect('settings');
        }

        $parkName = trim($_POST['park_name'] ?? 'Janti Park');
        $maxCap = max(1, (int)($_POST['max_capacity'] ?? 100));
        $override = isset($_POST['allow_over_capacity_by_admin']) ? 1 : 0;

        $this->settingModel->update([
            'park_name' => $parkName,
            'max_capacity' => $maxCap,
            'allow_over_capacity_by_admin' => $override,
        ], current_user()['id']);

        log_activity($this->pdo, current_user()['id'], 'UPDATE_CAPACITY', 'parking_settings', 1, "Kapasitas maksimal diubah menjadi {$maxCap} (Override: {$override})");
        set_flash('success', 'Pengaturan kapasitas parkir berhasil disimpan.');
        redirect('settings');
    }

    public function updateRate(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Permintaan tidak valid.');
            redirect('settings');
        }

        $id = (int)($_POST['id'] ?? 0);
        $flatRate = max(0, (float)($_POST['flat_rate'] ?? 0));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $this->rateModel->updateRate($id, $flatRate, $isActive, current_user()['id']);
        log_activity($this->pdo, current_user()['id'], 'UPDATE_RATE', 'parking_rates', $id, "Tarif ID {$id} diubah menjadi Rp" . number_format($flatRate, 0, ',', '.'));
        set_flash('success', 'Tarif parkir berhasil diperbarui (riwayat transaksi lama tetap aman).');
        redirect('settings');
    }
}
