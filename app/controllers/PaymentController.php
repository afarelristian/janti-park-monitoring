<?php
// app/controllers/PaymentController.php

require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/ParkingSetting.php';

class PaymentController
{
    private PDO $pdo;
    private Payment $model;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->model = new Payment($pdo);
    }

    public function index(): void
    {
        $pageTitle = 'Pembayaran Parkir';
        $activeMenu = 'payments';

        $search = trim($_GET['search'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $selectedTrxId = (int)($_GET['trx'] ?? 0);

        $selectedPayment = null;
        if ($selectedTrxId > 0) {
            $selectedPayment = $this->model->findByTransactionId($selectedTrxId);
        }

        $payments = $this->model->getUnpaidAndHistory($search, $status);
        $setting = (new ParkingSetting($this->pdo))->get();

        require __DIR__ . '/../../views/payments/index.php';
    }

    public function confirm(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Permintaan tidak valid.');
            redirect('payments');
        }

        $paymentId = (int)($_POST['payment_id'] ?? 0);
        $method = $_POST['payment_method'] ?? 'tunai';
        $amountPaid = (float)($_POST['amount_paid'] ?? 0);
        $qrisVerified = isset($_POST['qris_verified']);
        $notes = trim($_POST['notes'] ?? '');

        $res = $this->model->confirmPayment(
            $paymentId,
            $method,
            $amountPaid,
            current_user()['id'],
            $qrisVerified,
            $notes
        );

        if ($res['ok']) {
            log_activity(
                $this->pdo,
                current_user()['id'],
                'PAYMENT_CONFIRMED',
                'payments',
                $paymentId,
                "Pembayaran LUNAS ({$method}) untuk {$res['trx_code']} sebesar " . format_rupiah($res['amount_due'])
            );
            set_flash('success', "Pembayaran {$res['trx_code']} berhasil dikonfirmasi (LUNAS). Silakan cetak struk.");
            header('Location: ' . BASE_URL . '/index.php?page=payments-receipt&id=' . $paymentId);
            exit;
        }

        set_flash('danger', $res['message']);
        redirect('payments');
    }

    public function receipt(): void
    {
        $paymentId = (int)($_GET['id'] ?? 0);
        $payment = $this->model->findById($paymentId);

        if (!$payment) {
            set_flash('danger', 'Data struk pembayaran tidak ditemukan.');
            redirect('payments');
        }

        $setting = (new ParkingSetting($this->pdo))->get();
        require __DIR__ . '/../../views/payments/receipt.php';
    }
}
