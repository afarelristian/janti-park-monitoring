<?php
// app/models/Report.php

class Report
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getVehicleReport(string $startDate, string $endDate): array
    {
        // Total masuk & rincian per kategori (non-dibatalkan)
        $stmtIn = $this->pdo->prepare(
            "SELECT
                COUNT(*) AS total_masuk,
                SUM(CASE WHEN vehicle_category = 'motor' THEN 1 ELSE 0 END) AS total_motor,
                SUM(CASE WHEN vehicle_category = 'mobil' THEN 1 ELSE 0 END) AS total_mobil,
                SUM(CASE WHEN vehicle_category = 'kereta_kelinci' THEN 1 ELSE 0 END) AS total_kereta_kelinci,
                SUM(CASE WHEN vehicle_category = 'mini_bus' THEN 1 ELSE 0 END) AS total_mini_bus
             FROM parking_transactions
             WHERE DATE(entry_time) BETWEEN :start AND :end
               AND status != 'dibatalkan'"
        );
        $stmtIn->execute([':start' => $startDate, ':end' => $endDate]);
        $inSummary = $stmtIn->fetch() ?: [];

        // Total keluar (status selesai)
        $stmtOut = $this->pdo->prepare(
            "SELECT COUNT(*) FROM parking_transactions
             WHERE DATE(exit_time) BETWEEN :start AND :end
               AND status = 'selesai'"
        );
        $stmtOut->execute([':start' => $startDate, ':end' => $endDate]);
        $totalKeluar = (int)$stmtOut->fetchColumn();

        // Rekap harian
        $stmtDaily = $this->pdo->prepare(
            "SELECT
                DATE(entry_time) AS tanggal,
                COUNT(*) AS masuk,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS keluar,
                SUM(CASE WHEN vehicle_category = 'motor' THEN 1 ELSE 0 END) AS motor,
                SUM(CASE WHEN vehicle_category = 'mobil' THEN 1 ELSE 0 END) AS mobil,
                SUM(CASE WHEN vehicle_category = 'kereta_kelinci' THEN 1 ELSE 0 END) AS kereta_kelinci,
                SUM(CASE WHEN vehicle_category = 'mini_bus' THEN 1 ELSE 0 END) AS mini_bus
             FROM parking_transactions
             WHERE DATE(entry_time) BETWEEN :start AND :end
               AND status != 'dibatalkan'
             GROUP BY DATE(entry_time)
             ORDER BY tanggal DESC"
        );
        $stmtDaily->execute([':start' => $startDate, ':end' => $endDate]);

        return [
            'total_masuk'          => (int)($inSummary['total_masuk'] ?? 0),
            'total_keluar'         => $totalKeluar,
            'total_motor'          => (int)($inSummary['total_motor'] ?? 0),
            'total_mobil'          => (int)($inSummary['total_mobil'] ?? 0),
            'total_kereta_kelinci' => (int)($inSummary['total_kereta_kelinci'] ?? 0),
            'total_mini_bus'       => (int)($inSummary['total_mini_bus'] ?? 0),
            'daily'                => $stmtDaily->fetchAll(),
        ];
    }

    public function getFinancialReport(string $startDate, string $endDate): array
    {
        // Ringkasan keuangan (hanya status LUNAS)
        $stmtSum = $this->pdo->prepare(
            "SELECT
                COUNT(*) AS total_transaksi,
                COALESCE(SUM(p.amount_due), 0) AS total_pendapatan,
                COALESCE(SUM(CASE WHEN p.payment_method = 'tunai' THEN p.amount_due ELSE 0 END), 0) AS pendapatan_tunai,
                COALESCE(SUM(CASE WHEN p.payment_method = 'qris' THEN p.amount_due ELSE 0 END), 0) AS pendapatan_qris
             FROM payments p
             WHERE p.payment_status = 'lunas'
               AND DATE(p.paid_at) BETWEEN :start AND :end"
        );
        $stmtSum->execute([':start' => $startDate, ':end' => $endDate]);
        $summary = $stmtSum->fetch() ?: [];

        // Pendapatan berdasarkan kategori kendaraan
        $stmtCat = $this->pdo->prepare(
            "SELECT
                pt.vehicle_category,
                COUNT(*) AS jumlah_transaksi,
                COALESCE(SUM(p.amount_due), 0) AS total
             FROM payments p
             INNER JOIN parking_transactions pt ON pt.id = p.transaction_id
             WHERE p.payment_status = 'lunas'
               AND DATE(p.paid_at) BETWEEN :start AND :end
             GROUP BY pt.vehicle_category
             ORDER BY total DESC"
        );
        $stmtCat->execute([':start' => $startDate, ':end' => $endDate]);

        // Riwayat pembayaran lunas
        $stmtHist = $this->pdo->prepare(
            "SELECT p.payment_code, p.payment_method, p.amount_due, p.paid_at,
                    pt.transaction_code, pt.vehicle_category, pt.plate_number,
                    u.name AS verified_by_name
             FROM payments p
             INNER JOIN parking_transactions pt ON pt.id = p.transaction_id
             LEFT JOIN users u ON u.id = p.verified_by
             WHERE p.payment_status = 'lunas'
               AND DATE(p.paid_at) BETWEEN :start AND :end
             ORDER BY p.paid_at DESC"
        );
        $stmtHist->execute([':start' => $startDate, ':end' => $endDate]);

        return [
            'total_transaksi'  => (int)($summary['total_transaksi'] ?? 0),
            'total_pendapatan' => (float)($summary['total_pendapatan'] ?? 0),
            'pendapatan_tunai' => (float)($summary['pendapatan_tunai'] ?? 0),
            'pendapatan_qris'  => (float)($summary['pendapatan_qris'] ?? 0),
            'by_category'      => $stmtCat->fetchAll(),
            'history'          => $stmtHist->fetchAll(),
        ];
    }
}
