<?php
// app/models/Camera.php

class Camera
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll(): array
    {
        return $this->pdo->query(
            "SELECT *,
                    CASE
                        WHEN last_heartbeat_at IS NOT NULL
                             AND TIMESTAMPDIFF(SECOND, last_heartbeat_at, NOW()) <= 30
                        THEN 'online'
                        ELSE 'offline'
                    END AS live_status
             FROM cameras
             ORDER BY camera_role ASC"
        )->fetchAll();
    }

    public function updateConfig(int $id, array $data): bool
    {
        $sql = "UPDATE cameras
                SET name = :name,
                    source_type = :source_type,
                    source_uri = :source_uri,
                    line_x1 = :x1,
                    line_y1 = :y1,
                    line_x2 = :x2,
                    line_y2 = :y2,
                    count_direction = :direction,
                    is_active = :is_active
                WHERE id = :id";
        return $this->pdo->prepare($sql)->execute([
            ':name'        => $data['name'],
            ':source_type' => $data['source_type'],
            ':source_uri'  => $data['source_uri'],
            ':x1'          => (int)$data['line_x1'],
            ':y1'          => (int)$data['line_y1'],
            ':x2'          => (int)$data['line_x2'],
            ':y2'          => (int)$data['line_y2'],
            ':direction'   => $data['count_direction'],
            ':is_active'   => (int)$data['is_active'],
            ':id'          => $id,
        ]);
    }
}
