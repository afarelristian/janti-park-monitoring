<?php
// app/controllers/AuthController.php

require_once __DIR__ . '/../models/User.php';

class AuthController
{
    private PDO $pdo;
    private User $userModel;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->userModel = new User($pdo);
    }

    public function showLogin(): void
    {
        if (is_logged_in()) {
            redirect('dashboard');
        }
        require __DIR__ . '/../../views/auth/login.php';
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('login');
        }

        // 1. Validasi CSRF Token
        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Sesi formulir tidak valid. Silakan muat ulang halaman.');
            redirect('login');
        }

        // 2. Validasi Input
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            set_flash('danger', 'Username dan password wajib diisi.');
            redirect('login');
        }

        // 3. Cek User di Database
        $user = $this->userModel->findByUsername($username);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            log_activity($this->pdo, null, 'LOGIN_FAILED', 'users', null, "Percobaan login gagal untuk username: {$username}");
            set_flash('danger', 'Username atau password salah.');
            redirect('login');
        }

        if ((int)$user['is_active'] !== 1) {
            set_flash('danger', 'Akun Anda dinonaktifkan. Hubungi Administrator.');
            redirect('login');
        }

        // 4. Regenerasi Session ID untuk mencegah Session Fixation
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'       => (int)$user['id'],
            'name'     => $user['name'],
            'username' => $user['username'],
            'role'     => $user['role'],
        ];

        $this->userModel->updateLastLogin((int)$user['id']);
        log_activity($this->pdo, (int)$user['id'], 'LOGIN_SUCCESS', 'users', (int)$user['id'], "User {$user['username']} ({$user['role']}) berhasil login.");

        set_flash('success', 'Selamat datang, ' . $user['name'] . '!');
        redirect('dashboard');
    }

    public function logout(): void
    {
        if (is_logged_in()) {
            $user = current_user();
            log_activity($this->pdo, $user['id'], 'LOGOUT', 'users', $user['id'], "User {$user['username']} logout dari sistem.");
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();

        header('Location: ' . BASE_URL . '/index.php?page=login');
        exit;
    }
}
