<?php
// app/controllers/DashboardController.php

require_once __DIR__ . '/../models/Dashboard.php';

class DashboardController
{
    private Dashboard $dashboardModel;

    public function __construct(PDO $pdo)
    {
        $this->dashboardModel = new Dashboard($pdo);
    }

    public function index(): void
    {
        $pageTitle = 'Dashboard Utama';
        $activeMenu = 'dashboard';
        $data = $this->dashboardModel->getDashboardData();

        require __DIR__ . '/../../views/dashboard/index.php';
    }
}
