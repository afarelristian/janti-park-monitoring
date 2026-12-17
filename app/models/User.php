<?php
// app/models/User.php

class User
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByUsername(string $username): ?array
    {
        $sql = "SELECT id, name, username, password_hash, role, is_active
                FROM users
                WHERE username = :username
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function updateLastLogin(int $userId): void
    {
        $sql = "UPDATE users SET last_login_at = NOW() WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $userId]);
    }

        public function getPaginated(string $search = '', string $role = '', int $page = 1, int $perPage = 10): array
    {
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = "(name LIKE :s_name OR username LIKE :s_user)";
            $params[':s_name'] = "%{$search}%";
            $params[':s_user'] = "%{$search}%";
        }
        if ($role !== '') {
            $where[] = "role = :role";
            $params[':role'] = $role;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM users {$whereSql}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $stmt = $this->pdo->prepare("SELECT id, name, username, role, is_active, last_login_at, created_at FROM users {$whereSql} ORDER BY id DESC LIMIT :limit OFFSET :offset");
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

    public function create(array $data): int
    {
        $sql = "INSERT INTO users (name, username, password_hash, role, is_active)
                VALUES (:name, :username, :password_hash, :role, :is_active)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':name'          => $data['name'],
            ':username'      => $data['username'],
            ':password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            ':role'          => $data['role'],
            ':is_active'     => (int)$data['is_active'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        if (!empty($data['password'])) {
            $sql = "UPDATE users SET name = :name, username = :username, password_hash = :password_hash, role = :role, is_active = :is_active WHERE id = :id";
            $params = [
                ':name'          => $data['name'],
                ':username'      => $data['username'],
                ':password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
                ':role'          => $data['role'],
                ':is_active'     => (int)$data['is_active'],
                ':id'            => $id,
            ];
        } else {
            $sql = "UPDATE users SET name = :name, username = :username, role = :role, is_active = :is_active WHERE id = :id";
            $params = [
                ':name'      => $data['name'],
                ':username'  => $data['username'],
                ':role'      => $data['role'],
                ':is_active' => (int)$data['is_active'],
                ':id'        => $id,
            ];
        }
        return $this->pdo->prepare($sql)->execute($params);
    }

    public function delete(int $id): bool
    {
        return $this->pdo->prepare("DELETE FROM users WHERE id = :id")->execute([':id' => $id]);
    }

}

