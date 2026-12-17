<?php
// app/models/ParkingTransaction.php

class ParkingTransaction
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getPaginated(
        string $search = '',
        string $category = '',
        string $status = '',
        int $page = 1,
        int $perPage = 10
    ): array {
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = "(pt.transaction_code LIKE :s_code OR pt.plate_number LIKE :s_plate)";
            $params[':s_code'] = "%{$search}%";
            $params[':s_plate'] = "%{$search}%";
        }
        if ($category !== '') {
            $where[] = "pt.vehicle_category = :category";
            $params[':category'] = $category;
        }
        if ($status !== '') {
            $where[] = "pt.status = :status";
            $params[':status'] = $status;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM parking_transactions pt {$whereSql}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
                $sql = "SELECT pt.*, CASE WHEN pt.status = 'dibatalkan' THEN 'dibatalkan' ELSE COALESCE(p.payment_status, 'belum_dibayar') END AS payment_status, p.payment_method
                FROM parking_transactions pt
                LEFT JOIN payments p ON p.transaction_id = pt.id
                {$whereSql}
                ORDER BY pt.entry_time DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows'       => $stmt->fetchAll(),
            'total'      => $total,
            'totalPages' => max(1, (int)ceil($total / $perPage)),
            'page'       => $page,
        ];
    }

    public function cancelTransaction(int $id, string $reason, int $adminId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT pt.id, pt.transaction_code, pt.status, COALESCE(p.payment_status, 'belum_dibayar') AS payment_status
             FROM parking_transactions pt
             LEFT JOIN payments p ON p.transaction_id = pt.id
             WHERE pt.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $trx = $stmt->fetch();

        if (!$trx) {
            return ['ok' => false, 'message' => 'Transaksi tidak ditemukan.'];
        }
        if ($trx['payment_status'] === 'lunas') {
            return ['ok' => false, 'message' => 'Transaksi yang sudah LUNAS tidak boleh dihapus atau dibatalkan sembarangan.'];
        }
        if ($trx['status'] === 'dibatalkan') {
            return ['ok' => false, 'message' => 'Transaksi ini sudah berstatus dibatalkan.'];
        }

        $this->pdo->beginTransaction();
        try {
            $updTrx = $this->pdo->prepare(
                "UPDATE parking_transactions SET status = 'dibatalkan', notes = :notes WHERE id = :id"
            );
            $updTrx->execute([':notes' => 'Dibatalkan: ' . $reason, ':id' => $id]);

            $updPay = $this->pdo->prepare(
                "UPDATE payments SET payment_status = 'dibatalkan', notes = :notes WHERE transaction_id = :id AND payment_status != 'lunas'"
            );
            $updPay->execute([':notes' => 'Dibatalkan bersama transaksi: ' . $reason, ':id' => $id]);

            $this->pdo->commit();
            return ['ok' => true, 'code' => $trx['transaction_code']];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            return ['ok' => false, 'message' => 'Gagal membatalkan transaksi.'];
        }
    }

        public function getCapacityInfo(): array
    {
        $setting = $this->pdo->query(
            "SELECT max_capacity, allow_over_capacity_by_admin FROM parking_settings LIMIT 1"
        )->fetch() ?: ['max_capacity' => 100, 'allow_over_capacity_by_admin' => 0];

        $current = (int)$this->pdo->query(
            "SELECT COUNT(*) FROM parking_transactions WHERE status = 'sedang_parkir'"
        )->fetchColumn();

        $max = (int)$setting['max_capacity'];
        return [
            'max_capacity'   => $max,
            'current_count'  => $current,
            'remaining'      => max(0, $max - $current),
            'is_full'        => ($max > 0 && $current >= $max),
            'allow_override' => ((int)$setting['allow_over_capacity_by_admin'] === 1),
        ];
    }

    public function generateTransactionCode(): string
    {
        $prefix = 'JP-' . date('Ymd') . '-';
        $random = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        return $prefix . $random;
    }

    public function createManualEntry(
        string $category,
        ?string $plateNumber,
        ?string $notes,
        int $userId,
        bool $adminOverride = false
    ): array {
        $cap = $this->getCapacityInfo();

        if ($cap['is_full'] && !$adminOverride) {
            return [
                'ok'      => false,
                'message' => 'AREA PARKIR PENUH! Kendaraan baru tidak dapat dicatat masuk tanpa izin khusus Admin.',
            ];
        }

        // Ambil tarif aktif untuk snapshot
        $stmtRate = $this->pdo->prepare(
            "SELECT id, flat_rate FROM parking_rates
             WHERE vehicle_category = :cat AND is_active = 1 LIMIT 1"
        );
        $stmtRate->execute([':cat' => $category]);
        $rate = $stmtRate->fetch();

        if (!$rate) {
            return ['ok' => false, 'message' => 'Tarif untuk kategori kendaraan ini belum aktif.'];
        }

        // Cari vehicle_id jika nomor polisi terdaftar di master data
        $vehicleId = null;
        if ($plateNumber !== null && $plateNumber !== '') {
            $stmtVeh = $this->pdo->prepare("SELECT id FROM vehicles WHERE plate_number = :plate LIMIT 1");
            $stmtVeh->execute([':plate' => $plateNumber]);
            $veh = $stmtVeh->fetch();
            if ($veh) {
                $vehicleId = (int)$veh['id'];
            }
        }

        $code = $this->generateTransactionCode();

        $sql = "INSERT INTO parking_transactions
                (transaction_code, vehicle_id, rate_id, vehicle_category, plate_number,
                 rate_snapshot, entry_source, entry_time, status, is_capacity_override, created_by, notes)
                VALUES
                (:code, :vehicle_id, :rate_id, :category, :plate,
                 :rate_snapshot, 'manual', NOW(), 'sedang_parkir', :override, :created_by, :notes)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':code'          => $code,
            ':vehicle_id'    => $vehicleId,
            ':rate_id'       => (int)$rate['id'],
            ':category'      => $category,
            ':plate'         => ($plateNumber !== '') ? $plateNumber : null,
            ':rate_snapshot' => (float)$rate['flat_rate'],
            ':override'      => $adminOverride ? 1 : 0,
            ':created_by'    => $userId,
            ':notes'         => ($notes !== '') ? $notes : null,
        ]);

        return [
            'ok'   => true,
            'id'   => (int)$this->pdo->lastInsertId(),
            'code' => $code,
            'rate' => (float)$rate['flat_rate'],
        ];
    }

    public function getActiveTransactions(string $search = '', string $category = ''): array
    {
        $where = ["pt.status = 'sedang_parkir'"];
        $params = [];

        if ($search !== '') {
            $where[] = "(pt.transaction_code LIKE :s_code OR pt.plate_number LIKE :s_plate)";
            $params[':s_code'] = "%{$search}%";
            $params[':s_plate'] = "%{$search}%";
        }
        if ($category !== '') {
            $where[] = "pt.vehicle_category = :category";
            $params[':category'] = $category;
        }

        $sql = "SELECT pt.*, COALESCE(p.payment_status, 'belum_dibayar') AS payment_status,
                       TIMESTAMPDIFF(MINUTE, pt.entry_time, NOW()) AS duration_minutes
                FROM parking_transactions pt
                LEFT JOIN payments p ON p.transaction_id = pt.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY pt.entry_time ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function prepareExit(int $transactionId, int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM parking_transactions WHERE id = :id AND status = 'sedang_parkir' LIMIT 1"
        );
        $stmt->execute([':id' => $transactionId]);
        $trx = $stmt->fetch();

        if (!$trx) {
            return ['ok' => false, 'message' => 'Transaksi aktif tidak ditemukan atau sudah selesai.'];
        }

        $this->pdo->beginTransaction();
        try {
            // Catat waktu keluar & petugas verifikasi (status tetap sedang_parkir hingga lunas)
            $upd = $this->pdo->prepare(
                "UPDATE parking_transactions
                 SET exit_time = COALESCE(exit_time, NOW()),
                     exit_source = 'manual',
                     verified_exit_by = :user_id
                 WHERE id = :id"
            );
            $upd->execute([':user_id' => $userId, ':id' => $transactionId]);

            // Pastikan baris tagihan di payments ada (status: belum_dibayar)
            $checkPay = $this->pdo->prepare("SELECT id FROM payments WHERE transaction_id = :trx_id LIMIT 1");
            $checkPay->execute([':trx_id' => $transactionId]);
            if (!$checkPay->fetch()) {
                $payCode = 'PAY-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
                $insPay = $this->pdo->prepare(
                    "INSERT INTO payments (payment_code, transaction_id, amount_due, payment_method, payment_status)
                     VALUES (:pay_code, :trx_id, :amount_due, 'tunai', 'belum_dibayar')"
                );
                $insPay->execute([
                    ':pay_code'   => $payCode,
                    ':trx_id'     => $transactionId,
                    ':amount_due' => (float)$trx['rate_snapshot'],
                ]);
            }

            $this->pdo->commit();
            return ['ok' => true, 'code' => $trx['transaction_code']];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            return ['ok' => false, 'message' => 'Gagal menyiapkan proses kendaraan keluar.'];
        }
    }

}
