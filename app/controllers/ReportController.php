<?php
// app/controllers/ReportController.php

require_once __DIR__ . '/../models/Report.php';

class ReportController
{
    private Report $model;

    public function __construct(PDO $pdo)
    {
        $this->model = new Report($pdo);
    }

    public function index(): void
    {
        $pageTitle = 'Laporan Kendaraan & Keuangan';
        $activeMenu = 'reports';

        $mode = $_GET['mode'] ?? 'harian'; // 'harian' atau 'bulanan'
        if ($mode === 'bulanan') {
            $month = $_GET['month'] ?? date('Y-m');
            if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
                $month = date('Y-m');
            }
            $startDate = $month . '-01';
            $endDate = date('Y-m-t', strtotime($startDate));
            $periodLabel = 'Bulan ' . date('F Y', strtotime($startDate));
        } else {
            $mode = 'harian';
            $startDate = $_GET['start_date'] ?? date('Y-m-d');
            $endDate = $_GET['end_date'] ?? date('Y-m-d');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) $startDate = date('Y-m-d');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) $endDate = date('Y-m-d');
            if ($startDate > $endDate) [$startDate, $endDate] = [$endDate, $startDate];
            $periodLabel = ($startDate === $endDate)
                ? 'Tanggal ' . date('d/m/Y', strtotime($startDate))
                : 'Periode ' . date('d/m/Y', strtotime($startDate)) . ' s/d ' . date('d/m/Y', strtotime($endDate));
        }

        $vehicleReport = $this->model->getVehicleReport($startDate, $endDate);
        $financialReport = $this->model->getFinancialReport($startDate, $endDate);

        require __DIR__ . '/../../views/reports/index.php';
    }
}
