<?php
/**
 * Model Log API (F5).
 */
class LogModel
{
    public static function paginate(PDO $pdo, int $page, int $limit, ?int $status = null, string $username = ''): array
    {
        $offset = ($page - 1) * $limit;
        $where = 'WHERE 1=1';
        $params = [];

        if ($status !== null && $status > 0) {
            $where .= ' AND status = :status';
            $params[':status'] = $status;
        }
        if ($username !== '') {
            $where .= ' AND username LIKE :username';
            $params[':username'] = '%' . $username . '%';
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM log_api {$where}");
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT id, waktu, method, path, status, ip, username, durasi_ms, keterangan
                FROM log_api
                {$where}
                ORDER BY id DESC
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
}
