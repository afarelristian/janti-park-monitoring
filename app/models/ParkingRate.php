<?php
// app/models/ParkingRate.php

class ParkingRate
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll(): array
    {
        return $this->pdo->query("SELECT * FROM parking_rates ORDER BY id ASC")->fetchAll();
    }

    public function updateRate(int $id, float $flatRate, int $isActive, int $updatedBy): bool
    {
        $sql = "UPDATE parking_rates
                SET flat_rate = :flat_rate, is_active = :is_active, updated_by = :updated_by
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':flat_rate'  => $flatRate,
            ':is_active'  => $isActive,
            ':updated_by' => $updatedBy,
            ':id'         => $id,
        ]);
    }
}
