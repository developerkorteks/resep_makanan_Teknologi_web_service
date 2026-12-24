<?php
/**
 * Model Ulasan (F4 & F2 - Resource Kedua, berelasi ke resep & users).
 */
class UlasanModel
{
    public static function paginate(
        PDO $pdo,
        int $page,
        int $limit,
        ?int $resepId = null,
        ?int $onlyUserId = null,
        string $q = '',
        string $sort = 'terbaru'
    ): array {
        $offset = ($page - 1) * $limit;

        $orderMap = [
            'terbaru'        => 'ul.created_at DESC, ul.id DESC',
            'terlama'        => 'ul.created_at ASC, ul.id ASC',
            'rating_tertinggi' => 'ul.rating DESC, ul.id DESC',
            'rating_terendah'  => 'ul.rating ASC, ul.id DESC',
        ];
        $orderBy = $orderMap[$sort] ?? $orderMap['terbaru'];

        $where = 'WHERE 1=1';
        $params = [];

        if ($resepId !== null) {
            $where .= ' AND ul.resep_id = :resep_id';
            $params[':resep_id'] = $resepId;
        }
        if ($onlyUserId !== null) {
            $where .= ' AND ul.user_id = :user_id';
            $params[':user_id'] = $onlyUserId;
        }
        if ($q !== '') {
            $where .= ' AND (ul.komentar LIKE :q1 OR r.judul LIKE :q2)';
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }

        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM ulasan ul JOIN resep r ON r.id = ul.resep_id {$where}"
        );
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT ul.*, u.username AS pengulas_username, u.nama AS pengulas_nama, r.judul AS resep_judul
                FROM ulasan ul
                JOIN users u ON u.id = ul.user_id
                JOIN resep r ON r.id = ul.resep_id
                {$where}
                ORDER BY {$orderBy}
                LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
        ];
    }

    public static function findById(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT ul.*, u.username AS pengulas_username, u.nama AS pengulas_nama, r.judul AS resep_judul
             FROM ulasan ul
             JOIN users u ON u.id = ul.user_id
             JOIN resep r ON r.id = ul.resep_id
             WHERE ul.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(PDO $pdo, int $resepId, int $userId, int $rating, string $komentar): array
    {
        $stmt = $pdo->prepare(
            'INSERT INTO ulasan (resep_id, user_id, rating, komentar)
             VALUES (:resep_id, :user_id, :rating, :komentar)'
        );
        $stmt->execute([
            ':resep_id' => $resepId,
            ':user_id'  => $userId,
            ':rating'   => $rating,
            ':komentar' => $komentar,
        ]);
        return self::findById($pdo, (int)$pdo->lastInsertId()) ?? [];
    }

    public static function update(PDO $pdo, int $id, array $data): ?array
    {
        $fields = [];
        $params = [':id' => $id];

        if (array_key_exists('rating', $data)) {
            $fields[] = 'rating = :rating';
            $params[':rating'] = $data['rating'];
        }
        if (array_key_exists('komentar', $data)) {
            $fields[] = 'komentar = :komentar';
            $params[':komentar'] = $data['komentar'];
        }
        if (empty($fields)) {
            return self::findById($pdo, $id);
        }

        $stmt = $pdo->prepare('UPDATE ulasan SET ' . implode(', ', $fields) . ' WHERE id = :id');
        $stmt->execute($params);
        return self::findById($pdo, $id);
    }

    public static function delete(PDO $pdo, int $id): bool
    {
        $stmt = $pdo->prepare('DELETE FROM ulasan WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
