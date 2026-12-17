<?php
// app/controllers/TransactionController.php

require_once __DIR__ . '/../models/ParkingTransaction.php';

class TransactionController
{
    private PDO $pdo;
    private ParkingTransaction $model;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->model = new ParkingTransaction($pdo);
    }

    public function index(): void
    {
        $pageTitle = 'Data Transaksi Parkir';
        $activeMenu = 'transactions';

        $search = trim($_GET['search'] ?? '');
        $category = trim($_GET['category'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $page = max(1, (int)($_GET['p'] ?? 1));

        $result = $this->model->getPaginated($search, $category, $status, $page, 10);
        require __DIR__ . '/../../views/transactions/index.php';
    }

    public function cancel(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Permintaan tidak valid.');
            redirect('transactions');
        }

        $id = (int)($_POST['id'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');
        if ($reason === '') {
            set_flash('danger', 'Alasan pembatalan wajib diisi.');
            redirect('transactions');
        }

        $res = $this->model->cancelTransaction($id, $reason, current_user()['id']);
        if ($res['ok']) {
            log_activity($this->pdo, current_user()['id'], 'CANCEL_TRANSACTION', 'parking_transactions', $id, "Membatalkan transaksi {$res['code']}. Alasan: {$reason}");
            set_flash('success', "Transaksi {$res['code']} berhasil dibatalkan.");
        } else {
            set_flash('danger', $res['message']);
        }
        redirect('transactions');
    }

        public function entryForm(): void
    {
        $pageTitle = 'Catat Kendaraan Masuk';
        $activeMenu = 'transactions';

        $capacity = $this->model->getCapacityInfo();
        $rates = $this->pdo->query("SELECT * FROM parking_rates WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
        require __DIR__ . '/../../views/transactions/entry.php';
    }

    public function storeManualEntry(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Permintaan tidak valid.');
            redirect('transactions-entry');
        }

        $category = $_POST['vehicle_category'] ?? '';
        $plate = strtoupper(trim($_POST['plate_number'] ?? ''));
        $notes = trim($_POST['notes'] ?? '');
        $requestOverride = isset($_POST['capacity_override']);

        if (!in_array($category, ['motor', 'mobil', 'kereta_kelinci', 'mini_bus'], true)) {
            set_flash('danger', 'Kategori kendaraan tidak valid.');
            redirect('transactions-entry');
        }

        $capacity = $this->model->getCapacityInfo();
        $adminOverride = ($requestOverride && has_role('admin') && $capacity['allow_override']);

        $res = $this->model->createManualEntry($category, $plate, $notes, current_user()['id'], $adminOverride);

        if ($res['ok']) {
            $overrideText = $adminOverride ? ' [OVERRIDE KAPASITAS]' : '';
            log_activity(
                $this->pdo,
                current_user()['id'],
                'MANUAL_ENTRY',
                'parking_transactions',
                $res['id'],
                "Kendaraan masuk manual {$res['code']} ({$category}){$overrideText}"
            );
            set_flash('success', "Kendaraan masuk tercatat! ID Transaksi: {$res['code']} (Tarif: " . format_rupiah($res['rate']) . ").");
            redirect('transactions-entry');
        }

        set_flash('danger', $res['message']);
        redirect('transactions-entry');
    }

    public function exitList(): void
    {
        $pageTitle = 'Proses Kendaraan Keluar';
        $activeMenu = 'transactions';

        $search = trim($_GET['search'] ?? '');
        $category = trim($_GET['category'] ?? '');
        $activeList = $this->model->getActiveTransactions($search, $category);

        require __DIR__ . '/../../views/transactions/exit.php';
    }

    public function processExit(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Permintaan tidak valid.');
            redirect('transactions-exit');
        }

        $id = (int)($_POST['transaction_id'] ?? 0);
        $res = $this->model->prepareExit($id, current_user()['id']);

        if ($res['ok']) {
            log_activity(
                $this->pdo,
                current_user()['id'],
                'VERIFY_EXIT',
                'parking_transactions',
                $id,
                "Verifikasi kendaraan keluar {$res['code']}, diteruskan ke pembayaran."
            );
            set_flash('info', "Kendaraan {$res['code']} siap dibayar. Lanjutkan konfirmasi pembayaran.");
            header('Location: ' . BASE_URL . '/index.php?page=payments&trx=' . $id);
            exit;
        }

        set_flash('danger', $res['message']);
        redirect('transactions-exit');
    }

}
