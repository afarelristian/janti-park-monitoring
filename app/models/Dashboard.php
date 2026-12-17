<?php
// app/models/Dashboard.php

class Dashboard
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getDashboardData(): array
    {
        // 1. Pengaturan Kapasitas
        $stmtSetting = $this->pdo->query("SELECT park_name, max_capacity FROM parking_settings LIMIT 1");
        $setting = $stmtSetting->fetch() ?: ['park_name' => 'Janti Park', 'max_capacity' => 100];
        $maxCapacity = (int)$setting['max_capacity'];

        // 2. Total Masuk Hari Ini (non-dibatalkan)
        $masukHariIni = (int)$this->pdo->query(
            "SELECT COUNT(*) FROM parking_transactions
             WHERE DATE(entry_time) = CURDATE() AND status != 'dibatalkan'"
        )->fetchColumn();

        // 3. Total Keluar Hari Ini
        $keluarHariIni = (int)$this->pdo->query(
            "SELECT COUNT(*) FROM parking_transactions
             WHERE DATE(exit_time) = CURDATE() AND status = 'selesai'"
        )->fetchColumn();

        // 4. Kendaraan Sedang di Area Parkir
        $sedangParkir = (int)$this->pdo->query(
            "SELECT COUNT(*) FROM parking_transactions WHERE status = 'sedang_parkir'"
        )->fetchColumn();

        $sisaKapasitas = max(0, $maxCapacity - $sedangParkir);
        $persentase = $maxCapacity > 0 ? round(($sedangParkir / $maxCapacity) * 100, 1) : 0;
        $isFull = ($maxCapacity > 0 && $sedangParkir >= $maxCapacity);

        // 5. Total Pendapatan Hari Ini (Lunas)
        $pendapatanHariIni = (float)$this->pdo->query(
            "SELECT COALESCE(SUM(amount_due), 0) FROM payments
             WHERE payment_status = 'lunas' AND DATE(paid_at) = CURDATE()"
        )->fetchColumn();

        // 6. Grafik Masuk & Keluar 7 Hari Terakhir
        $dates = [];
        $masukSeries = [];
        $keluarSeries = [];
        $pendapatanSeries = [];

        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $dates[$d] = date('d M', strtotime($d));
            $masukSeries[$d] = 0;
            $keluarSeries[$d] = 0;
            $pendapatanSeries[$d] = 0.0;
        }

        $stmtIn = $this->pdo->query(
            "SELECT DATE(entry_time) AS tgl, COUNT(*) AS total
             FROM parking_transactions
             WHERE entry_time >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND status != 'dibatalkan'
             GROUP BY DATE(entry_time)"
        );
        foreach ($stmtIn->fetchAll() as $row) {
            if (isset($masukSeries[$row['tgl']])) {
                $masukSeries[$row['tgl']] = (int)$row['total'];
            }
        }

        $stmtOut = $this->pdo->query(
            "SELECT DATE(exit_time) AS tgl, COUNT(*) AS total
             FROM parking_transactions
             WHERE exit_time >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND status = 'selesai'
             GROUP BY DATE(exit_time)"
        );
        foreach ($stmtOut->fetchAll() as $row) {
            if (isset($keluarSeries[$row['tgl']])) {
                $keluarSeries[$row['tgl']] = (int)$row['total'];
            }
        }

        $stmtRev = $this->pdo->query(
            "SELECT DATE(paid_at) AS tgl, COALESCE(SUM(amount_due), 0) AS total
             FROM payments
             WHERE payment_status = 'lunas' AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(paid_at)"
        );
        foreach ($stmtRev->fetchAll() as $row) {
            if (isset($pendapatanSeries[$row['tgl']])) {
                $pendapatanSeries[$row['tgl']] = (float)$row['total'];
            }
        }

        // 7. Statistik Kategori Kendaraan Hari Ini
        $categories = [
            'motor'          => 0,
            'mobil'          => 0,
            'kereta_kelinci' => 0,
            'mini_bus'       => 0,
        ];
        $stmtCat = $this->pdo->query(
            "SELECT vehicle_category, COUNT(*) AS total
             FROM parking_transactions
             WHERE DATE(entry_time) = CURDATE() AND status != 'dibatalkan'
             GROUP BY vehicle_category"
        );
        foreach ($stmtCat->fetchAll() as $row) {
            if (isset($categories[$row['vehicle_category']])) {
                $categories[$row['vehicle_category']] = (int)$row['total'];
            }
        }

        // 8. Aktivitas Kendaraan Terbaru (10 data terakhir)
        $stmtRecent = $this->pdo->query(
            "SELECT pt.transaction_code, pt.vehicle_category, pt.plate_number,
                    pt.entry_source, pt.entry_time, pt.exit_time, pt.status,
                    COALESCE(p.payment_status, 'belum_dibayar') AS payment_status
             FROM parking_transactions pt
             LEFT JOIN payments p ON p.transaction_id = pt.id
             ORDER BY pt.entry_time DESC
             LIMIT 10"
        );
        $recentActivities = $stmtRecent->fetchAll();

        // 9. Status Kamera & Sistem AI
        $stmtCam = $this->pdo->query(
            "SELECT id, name, camera_role, source_type, connection_status,
                    last_heartbeat_at,
                    CASE
                        WHEN last_heartbeat_at IS NOT NULL
                             AND TIMESTAMPDIFF(SECOND, last_heartbeat_at, NOW()) <= 30
                        THEN 'online'
                        ELSE 'offline'
                    END AS live_status
             FROM cameras
             ORDER BY camera_role ASC"
        );
        $cameras = $stmtCam->fetchAll();

        $aiStatus = 'offline';
        foreach ($cameras as $cam) {
            if ($cam['live_status'] === 'online') {
                $aiStatus = 'online';
                break;
            }
        }

        return [
            'summary' => [
                'park_name'          => $setting['park_name'],
                'masuk_hari_ini'     => $masukHariIni,
                'keluar_hari_ini'    => $keluarHariIni,
                'sedang_parkir'      => $sedangParkir,
                'max_capacity'       => $maxCapacity,
                'sisa_kapasitas'     => $sisaKapasitas,
                'persentase'         => $persentase,
                'is_full'            => $isFull,
                'pendapatan_hari_ini'=> $pendapatanHariIni,
            ],
            'charts' => [
                'labels'     => array_values($dates),
                'masuk'      => array_values($masukSeries),
                'keluar'     => array_values($keluarSeries),
                'pendapatan' => array_values($pendapatanSeries),
                'kategori'   => array_values($categories),
            ],
            'recent_activities' => $recentActivities,
            'cameras'           => $cameras,
            'ai_status'         => $aiStatus,
            'updated_at'        => date('H:i:s'),
        ];
    }
}
