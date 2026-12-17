<?php
// app/controllers/UserController.php

require_once __DIR__ . '/../models/User.php';

class UserController
{
    private PDO $pdo;
    private User $model;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->model = new User($pdo);
    }

    public function index(): void
    {
        $pageTitle = 'Manajemen User';
        $activeMenu = 'users';

        $search = trim($_GET['search'] ?? '');
        $role = trim($_GET['role'] ?? '');
        $page = max(1, (int)($_GET['p'] ?? 1));

        $result = $this->model->getPaginated($search, $role, $page, 10);
        require __DIR__ . '/../../views/users/index.php';
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Permintaan tidak valid.');
            redirect('users');
        }

        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'penjaga';
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '' || $username === '' || strlen($password) < 6) {
            set_flash('danger', 'Nama, username, dan password (minimal 6 karakter) wajib diisi.');
            redirect('users');
        }

        try {
            $id = $this->model->create([
                'name' => $name,
                'username' => $username,
                'password' => $password,
                'role' => in_array($role, ['admin', 'penjaga'], true) ? $role : 'penjaga',
                'is_active' => $isActive,
            ]);
            log_activity($this->pdo, current_user()['id'], 'CREATE_USER', 'users', $id, "Membuat user {$username} ({$role})");
            set_flash('success', 'Pengguna baru berhasil ditambahkan.');
        } catch (PDOException $e) {
            set_flash('danger', 'Username sudah digunakan.');
        }
        redirect('users');
    }

    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Permintaan tidak valid.');
            redirect('users');
        }

        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'penjaga';
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($password !== '' && strlen($password) < 6) {
            set_flash('danger', 'Password baru minimal 6 karakter.');
            redirect('users');
        }

        try {
            $this->model->update($id, [
                'name' => $name,
                'username' => $username,
                'password' => $password,
                'role' => in_array($role, ['admin', 'penjaga'], true) ? $role : 'penjaga',
                'is_active' => $isActive,
            ]);
            log_activity($this->pdo, current_user()['id'], 'UPDATE_USER', 'users', $id, "Memperbarui user {$username} ({$role})");
            set_flash('success', 'Data pengguna berhasil diperbarui.');
        } catch (PDOException $e) {
            set_flash('danger', 'Gagal memperbarui: username sudah digunakan.');
        }
        redirect('users');
    }

    public function delete(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Permintaan tidak valid.');
            redirect('users');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id === current_user()['id']) {
            set_flash('danger', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
            redirect('users');
        }

        $this->model->delete($id);
        log_activity($this->pdo, current_user()['id'], 'DELETE_USER', 'users', $id, "Menghapus user ID {$id}");
        set_flash('success', 'Pengguna berhasil dihapus.');
        redirect('users');
    }
}
