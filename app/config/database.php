<?php
// app/config/database.php

class Database
{
    private static ?PDO $instance = null;

    private string $host = '127.0.0.1';
    private string $dbName = 'janti_park_db';
    private string $username = 'root';
    private string $password = '1234'; // Default Laragon kosong
    private string $charset = 'utf8mb4';

    private function __construct() {}

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $db = new self();
            $dsn = "mysql:host={$db->host};dbname={$db->dbName};charset={$db->charset}";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, $db->username, $db->password, $options);
            } catch (PDOException $e) {
                error_log('Koneksi Database Gagal: ' . $e->getMessage());
                die('Terjadi gangguan koneksi database. Silakan hubungi administrator.');
            }
        }

        return self::$instance;
    }
}
