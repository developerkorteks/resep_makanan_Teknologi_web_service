<?php
/**
 * Views Log API (F5 - Khusus Admin).
 */
class LogViews
{
    public static function list(Request $request): void
    {
        UserPermissions::requireAdmin($request);

        $page = max(1, (int)($request->query['page'] ?? 1));
        $limit = min(100, max(1, (int)($request->query['limit'] ?? 20)));
        $status = isset($request->query['status']) && $request->query['status'] !== ''
            ? (int)$request->query['status']
            : null;
        $username = trim((string)($request->query['username'] ?? ''));

        $pdo = Database::getConnection();
        $result = LogModel::paginate($pdo, $page, $limit, $status, $username);

        Response::json([
            'status' => 'success',
            'data' => $result['items'],
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $result['total'],
                'total_pages' => (int)ceil($result['total'] / $limit),
            ],
        ], 200);
    }
}
