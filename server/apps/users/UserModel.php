<?php
/**
 * Model User (mirip Django User Model / Manager).
 */
class UserModel
{
    public static function findByUsername(PDO $pdo, string $username): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findById(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT id, nama, username, email, role, created_at FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function existsUsernameOrEmail(PDO $pdo, string $username, string $email): bool
    {
        $stmt = $pdo->prepare(
            'SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1'
        );
        $stmt->execute([
            ':username' => $username,
            ':email' => $email,
        ]);
        return (bool)$stmt->fetch();
    }

    public static function create(PDO $pdo, array $data): array
    {
        $stmt = $pdo->prepare(
            'INSERT INTO users (nama, username, email, password_hash, role)
             VALUES (:nama, :username, :email, :password_hash, :role)'
        );
        $stmt->execute([
            ':nama' => $data['nama'],
            ':username' => $data['username'],
            ':email' => $data['email'],
            ':password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            ':role' => 'anggota', // Selalu role terendah (F1)
        ]);

        $id = (int)$pdo->lastInsertId();
        return self::findById($pdo, $id) ?? [];
    }

    public static function paginate(PDO $pdo, int $page, int $limit): array
    {
        $offset = ($page - 1) * $limit;

        $total = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

        $stmt = $pdo->prepare(
            'SELECT id, nama, username, email, role, created_at
             FROM users
             ORDER BY id ASC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
        ];
    }

    public static function updateRole(PDO $pdo, int $id, string $role): ?array
    {
        $stmt = $pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
        $stmt->execute([
            ':role' => $role,
            ':id' => $id,
        ]);
        return self::findById($pdo, $id);
    }
}
