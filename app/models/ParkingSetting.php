<?php
// app/models/ParkingSetting.php

class ParkingSetting
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function get(): array
    {
        return $this->pdo->query("SELECT * FROM parking_settings LIMIT 1")->fetch() ?: [];
    }

    public function update(array $data, int $updatedBy): bool
    {
        $sql = "UPDATE parking_settings
                SET park_name = :park_name,
                    max_capacity = :max_capacity,
                    allow_over_capacity_by_admin = :allow_override,
                    updated_by = :updated_by
                WHERE id = 1";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':park_name'      => $data['park_name'],
            ':max_capacity'   => (int)$data['max_capacity'],
            ':allow_override' => (int)$data['allow_over_capacity_by_admin'],
            ':updated_by'     => $updatedBy,
        ]);
    }
}
