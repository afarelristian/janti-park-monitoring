<?php
// app/controllers/VehicleController.php

require_once __DIR__ . '/../models/Vehicle.php';

class VehicleController
{
    private PDO $pdo;
    private Vehicle $model;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->model = new Vehicle($pdo);
    }

    public function index(): void
    {
        $pageTitle = 'Data Kendaraan';
        $activeMenu = 'vehicles';

        $search = trim($_GET['search'] ?? '');
        $category = trim($_GET['category'] ?? '');
        $page = max(1, (int)($_GET['p'] ?? 1));

        $result = $this->model->getPaginated($search, $category, $page, 10);
        require __DIR__ . '/../../views/vehicles/index.php';
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Permintaan tidak valid.');
            redirect('vehicles');
        }

        $data = [
            'plate_number'     => strtoupper(trim($_POST['plate_number'] ?? '')),
            'vehicle_category' => $_POST['vehicle_category'] ?? '',
            'owner_name'       => trim($_POST['owner_name'] ?? ''),
            'notes'            => trim($_POST['notes'] ?? ''),
        ];

        if (!in_array($data['vehicle_category'], ['motor', 'mobil', 'kereta_kelinci', 'mini_bus'], true)) {
            set_flash('danger', 'Kategori kendaraan tidak valid.');
            redirect('vehicles');
        }

        try {
            $id = $this->model->create($data);
            log_activity($this->pdo, current_user()['id'], 'CREATE_VEHICLE', 'vehicles', $id, "Menambah data kendaraan ({$data['vehicle_category']}) {$data['plate_number']}");
            set_flash('success', 'Data kendaraan berhasil ditambahkan.');
        } catch (PDOException $e) {
            set_flash('danger', 'Gagal menyimpan: nomor polisi kemungkinan sudah terdaftar.');
        }
        redirect('vehicles');
    }

    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Permintaan tidak valid.');
            redirect('vehicles');
        }

        $id = (int)($_POST['id'] ?? 0);
        $data = [
            'plate_number'     => strtoupper(trim($_POST['plate_number'] ?? '')),
            'vehicle_category' => $_POST['vehicle_category'] ?? '',
            'owner_name'       => trim($_POST['owner_name'] ?? ''),
            'notes'            => trim($_POST['notes'] ?? ''),
        ];

        try {
            $this->model->update($id, $data);
            log_activity($this->pdo, current_user()['id'], 'UPDATE_VEHICLE', 'vehicles', $id, "Memperbarui data kendaraan ID {$id}");
            set_flash('success', 'Data kendaraan berhasil diperbarui.');
        } catch (PDOException $e) {
            set_flash('danger', 'Gagal memperbarui: nomor polisi sudah digunakan.');
        }
        redirect('vehicles');
    }

    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Permintaan tidak valid.');
            redirect('vehicles');
        }

        $id = (int)($_POST['id'] ?? 0);
        $this->model->delete($id);
        log_activity($this->pdo, current_user()['id'], 'DELETE_VEHICLE', 'vehicles', $id, "Menghapus data kendaraan ID {$id}");
        set_flash('success', 'Data kendaraan berhasil dihapus.');
        redirect('vehicles');
    }
}
