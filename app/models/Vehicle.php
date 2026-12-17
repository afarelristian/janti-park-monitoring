<?php
// app/models/Vehicle.php

class Vehicle
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getPaginated(string $search = '', string $category = '', int $page = 1, int $perPage = 10): array
    {
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = "(plate_number LIKE :search_plate OR owner_name LIKE :search_owner)";
            $params[':search_plate'] = "%{$search}%";
            $params[':search_owner'] = "%{$search}%";
        }

        if ($category !== '') {
            $where[] = "vehicle_category = :category";
            $params[':category'] = $category;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM vehicles {$whereSql}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT * FROM vehicles {$whereSql} ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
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

    public function create(array $data): int
    {
        $sql = "INSERT INTO vehicles (plate_number, vehicle_category, owner_name, notes)
                VALUES (:plate_number, :vehicle_category, :owner_name, :notes)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':plate_number'     => $data['plate_number'] ?: null,
            ':vehicle_category' => $data['vehicle_category'],
            ':owner_name'       => $data['owner_name'] ?: null,
            ':notes'            => $data['notes'] ?: null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE vehicles
                SET plate_number = :plate_number,
                    vehicle_category = :vehicle_category,
                    owner_name = :owner_name,
                    notes = :notes
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':plate_number'     => $data['plate_number'] ?: null,
            ':vehicle_category' => $data['vehicle_category'],
            ':owner_name'       => $data['owner_name'] ?: null,
            ':notes'            => $data['notes'] ?: null,
            ':id'               => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM vehicles WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
