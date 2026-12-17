<?php
// app/middleware/AuthMiddleware.php

class AuthMiddleware
{
    public static function requireLogin(): void
    {
        if (!is_logged_in()) {
            set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses sistem.');
            redirect('login');
        }
    }

    /**
     * @param array<int, string> $allowedRoles
     */
    public static function requireRole(array $allowedRoles): void
    {
        self::requireLogin();

        $userRole = $_SESSION['user']['role'] ?? '';
        if (!in_array($userRole, $allowedRoles, true)) {
            http_response_code(403);
            require __DIR__ . '/../../views/errors/403.php';
            exit;
        }
    }
}
