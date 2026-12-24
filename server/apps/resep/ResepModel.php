<?php
/**
 * Model Resep (F4 - Resource Utama).
 */
class ResepModel
{
    public static function paginate(PDO $pdo, int $page, int $limit, string $q = '', string $sort = 'terbaru'): array
    {
        $offset = ($page - 1) * $limit;

        $orderMap = [
            'terbaru'    => 'r.created_at DESC, r.id DESC',
            'terlama'    => 'r.created_at ASC, r.id ASC',
            'judul_asc'  => 'r.judul ASC',
            'judul_desc' => 'r.judul DESC',
        ];
        $orderBy = $orderMap[$sort] ?? $orderMap['terbaru'];

        $where = 'WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $where .= ' AND (r.judul LIKE :q1 OR r.kategori LIKE :q2 OR r.asal_negara LIKE :q3)';
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM resep r {$where}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT r.*, u.username AS penulis_username, u.nama AS penulis_nama,
                       ROUND(AVG(ul.rating), 1) AS rata_rating,
                       COUNT(ul.id) AS total_ulasan
                FROM resep r
                JOIN users u ON u.id = r.user_id
                LEFT JOIN ulasan ul ON ul.resep_id = r.id
                {$where}
                GROUP BY r.id
                ORDER BY {$orderBy}
                LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_STR);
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
            'SELECT r.*, u.username AS penulis_username, u.nama AS penulis_nama,
                    ROUND(AVG(ul.rating), 1) AS rata_rating,
                    COUNT(ul.id) AS total_ulasan
             FROM resep r
             JOIN users u ON u.id = r.user_id
             LEFT JOIN ulasan ul ON ul.resep_id = r.id
             WHERE r.id = :id
             GROUP BY r.id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(PDO $pdo, int $userId, array $data): array
    {
        $stmt = $pdo->prepare(
            'INSERT INTO resep (user_id, judul, kategori, asal_negara, bahan, langkah, status_moderasi)
             VALUES (:user_id, :judul, :kategori, :asal_negara, :bahan, :langkah, :status_moderasi)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':judul' => $data['judul'],
            ':kategori' => $data['kategori'],
            ':asal_negara' => $data['asal_negara'],
            ':bahan' => $data['bahan'],
            ':langkah' => $data['langkah'],
            ':status_moderasi' => 'aktif',
        ]);
        return self::findById($pdo, (int)$pdo->lastInsertId()) ?? [];
    }

    public static function update(PDO $pdo, int $id, array $data): ?array
    {
        $fields = [];
        $params = [':id' => $id];

        foreach (['judul', 'kategori', 'asal_negara', 'bahan', 'langkah', 'status_moderasi'] as $col) {
            if (array_key_exists($col, $data)) {
                $fields[] = "{$col} = :{$col}";
                $params[":{$col}"] = $data[$col];
            }
        }

        if (empty($fields)) {
            return self::findById($pdo, $id);
        }

        $sql = 'UPDATE resep SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return self::findById($pdo, $id);
    }

    public static function delete(PDO $pdo, int $id): bool
    {
        $stmt = $pdo->prepare('DELETE FROM resep WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
