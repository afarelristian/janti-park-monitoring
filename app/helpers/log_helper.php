<?php
// app/helpers/log_helper.php

function log_activity(
    PDO $pdo,
    ?int $userId,
    string $action,
    string $entityType,
    ?int $entityId,
    string $description
): void {
    $sql = "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address)
            VALUES (:user_id, :action, :entity_type, :entity_id, :description, :ip_address)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':user_id'     => $userId,
        ':action'      => $action,
        ':entity_type' => $entityType,
        ':entity_id'   => $entityId,
        ':description' => $description,
        ':ip_address'  => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}
