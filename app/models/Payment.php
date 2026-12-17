<?php
// app/models/Payment.php

class Payment
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getUnpaidAndHistory(string $search = '', string $status = ''): array
    {
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = "(pt.transaction_code LIKE :s_code OR pt.plate_number LIKE :s_plate OR p.payment_code LIKE :s_pay)";
            $params[':s_code'] = "%{$search}%";
            $params[':s_plate'] = "%{$search}%";
            $params[':s_pay'] = "%{$search}%";
        }
        if ($status !== '') {
            $where[] = "p.payment_status = :status";
            $params[':status'] = $status;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT p.*, pt.transaction_code, pt.vehicle_category, pt.plate_number,
                       pt.entry_time, pt.exit_time, pt.rate_snapshot, pt.status AS trx_status,
                       u.name AS verified_by_name
                FROM payments p
                INNER JOIN parking_transactions pt ON pt.id = p.transaction_id
                LEFT JOIN users u ON u.id = p.verified_by
                {$whereSql}
                ORDER BY
                    CASE WHEN p.payment_status = 'belum_dibayar' THEN 0 ELSE 1 END,
                    p.updated_at DESC
                LIMIT 50";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findByTransactionId(int $transactionId): ?array
    {
        $sql = "SELECT p.*, pt.transaction_code, pt.vehicle_category, pt.plate_number,
                       pt.entry_time, pt.exit_time, pt.rate_snapshot, pt.status AS trx_status,
                       TIMESTAMPDIFF(MINUTE, pt.entry_time, COALESCE(pt.exit_time, NOW())) AS duration_minutes,
                       u.name AS verified_by_name
                FROM payments p
                INNER JOIN parking_transactions pt ON pt.id = p.transaction_id
                LEFT JOIN users u ON u.id = p.verified_by
                WHERE p.transaction_id = :trx_id
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':trx_id' => $transactionId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $paymentId): ?array
    {
        $sql = "SELECT p.*, pt.transaction_code, pt.vehicle_category, pt.plate_number,
                       pt.entry_time, pt.exit_time, pt.rate_snapshot, pt.status AS trx_status,
                       TIMESTAMPDIFF(MINUTE, pt.entry_time, COALESCE(pt.exit_time, NOW())) AS duration_minutes,
                       u.name AS verified_by_name
                FROM payments p
                INNER JOIN parking_transactions pt ON pt.id = p.transaction_id
                LEFT JOIN users u ON u.id = p.verified_by
                WHERE p.id = :id
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $paymentId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function confirmPayment(
        int $paymentId,
        string $method,
        float $amountPaid,
        int $verifiedBy,
        bool $qrisVerified = false,
        string $notes = ''
    ): array {
        if (!in_array($method, ['tunai', 'qris'], true)) {
            return ['ok' => false, 'message' => 'Metode pembayaran tidak valid.'];
        }

        if ($method === 'qris' && !$qrisVerified) {
            return ['ok' => false, 'message' => 'Anda wajib mencentang verifikasi pembayaran QRIS sudah diterima.'];
        }

        $this->pdo->beginTransaction();
        try {
            // Kunci baris pembayaran untuk mencegah pembayaran ganda
            $stmt = $this->pdo->prepare(
                "SELECT p.*, pt.transaction_code, pt.rate_snapshot
                 FROM payments p
                 INNER JOIN parking_transactions pt ON pt.id = p.transaction_id
                 WHERE p.id = :id FOR UPDATE"
            );
            $stmt->execute([':id' => $paymentId]);
            $payment = $stmt->fetch();

            if (!$payment) {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Data tagihan pembayaran tidak ditemukan.'];
            }

            if ($payment['payment_status'] === 'lunas') {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Pembayaran ini sudah LUNAS. Pembayaran ganda diblokir.'];
            }

            if ($payment['payment_status'] === 'dibatalkan') {
                $this->pdo->rollBack();
                return ['ok' => false, 'message' => 'Tagihan ini sudah dibatalkan.'];
            }

            $amountDue = (float)$payment['rate_snapshot'];

            if ($method === 'tunai') {
                if ($amountPaid < $amountDue) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'message' => 'Nominal uang diterima kurang dari tarif parkir.'];
                }
                $changeAmount = $amountPaid - $amountDue;
            } else {
                $amountPaid = $amountDue;
                $changeAmount = 0.0;
            }

            $updPay = $this->pdo->prepare(
                "UPDATE payments
                 SET amount_due = :amount_due,
                     amount_paid = :amount_paid,
                     change_amount = :change_amount,
                     payment_method = :method,
                     payment_status = 'lunas',
                     verified_by = :verified_by,
                     paid_at = NOW(),
                     notes = :notes
                 WHERE id = :id"
            );
            $updPay->execute([
                ':amount_due'    => $amountDue,
                ':amount_paid'   => $amountPaid,
                ':change_amount' => $changeAmount,
                ':method'        => $method,
                ':verified_by'   => $verifiedBy,
                ':notes'         => $notes !== '' ? $notes : null,
                ':id'            => $paymentId,
            ]);

            $updTrx = $this->pdo->prepare(
                "UPDATE parking_transactions
                 SET status = 'selesai',
                     exit_time = COALESCE(exit_time, NOW()),
                     verified_exit_by = COALESCE(verified_exit_by, :verified_by)
                 WHERE id = :trx_id"
            );
            $updTrx->execute([
                ':verified_by' => $verifiedBy,
                ':trx_id'      => (int)$payment['transaction_id'],
            ]);

            $this->pdo->commit();
            return [
                'ok'           => true,
                'payment_id'   => $paymentId,
                'trx_code'     => $payment['transaction_code'],
                'amount_due'   => $amountDue,
                'change'       => $changeAmount,
            ];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            return ['ok' => false, 'message' => 'Terjadi kesalahan saat memproses pembayaran.'];
        }
    }
}
