<?php
/**
 * Views Resep (mirip DRF ModelViewSet).
 */
class ResepViews
{
    public static function list(Request $request): void
    {
        $page = max(1, (int)($request->query['page'] ?? 1));
        $limit = min(50, max(1, (int)($request->query['limit'] ?? 10)));
        $q = trim((string)($request->query['q'] ?? ''));
        $sort = trim((string)($request->query['sort'] ?? 'terbaru'));

        $pdo = Database::getConnection();
        $result = ResepModel::paginate($pdo, $page, $limit, $q, $sort);

        Response::json([
            'status' => 'success',
            'data' => array_map([ResepSerializer::class, 'serialize'], $result['items']),
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $result['total'],
                'total_pages' => (int)ceil($result['total'] / $limit),
            ],
        ], 200);
    }

    public static function detail(Request $request, array $params): void
    {
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            Response::error('ID resep tidak valid', 400);
            return;
        }

        $pdo = Database::getConnection();
        $resep = ResepModel::findById($pdo, $id);
        if ($resep === null) {
            Response::error('Resep tidak ditemukan', 404);
            return;
        }

        Response::json([
            'status' => 'success',
            'data' => ResepSerializer::serialize($resep),
        ], 200);
    }

    public static function create(Request $request): void
    {
        $authUser = JwtAuth::requireAuth($request);

        $check = ResepSerializer::validateCreate($request->body);
        if (!$check['valid']) {
            Response::error('Validasi resep gagal', 422, $check['errors']);
            return;
        }

        $pdo = Database::getConnection();
        $created = ResepModel::create($pdo, (int)$authUser['sub'], $check['data']);

        Response::json([
            'status' => 'success',
            'message' => 'Resep berhasil ditambahkan',
            'data' => ResepSerializer::serialize($created),
        ], 201);
    }

    public static function update(Request $request, array $params): void
    {
        $authUser = JwtAuth::requireAuth($request);
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            Response::error('ID resep tidak valid', 400);
            return;
        }

        $pdo = Database::getConnection();
        $resep = ResepModel::findById($pdo, $id);
        if ($resep === null) {
            Response::error('Resep tidak ditemukan', 404);
            return;
        }

        if (!ResepPermissions::canModify($authUser, $resep)) {
            Response::error('Akses ditolak: Anda hanya boleh mengubah resep milik sendiri', 403);
            return;
        }

        $check = ResepSerializer::validateUpdate($request->body, ResepPermissions::canModerate($authUser));
        if (!$check['valid']) {
            Response::error('Validasi pembaruan resep gagal', 422, $check['errors']);
            return;
        }

        $updated = ResepModel::update($pdo, $id, $check['data']);
        Response::json([
            'status' => 'success',
            'message' => 'Resep berhasil diperbarui',
            'data' => ResepSerializer::serialize($updated),
        ], 200);
    }

    public static function destroy(Request $request, array $params): void
    {
        $authUser = JwtAuth::requireAuth($request);
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            Response::error('ID resep tidak valid', 400);
            return;
        }

        $pdo = Database::getConnection();
        $resep = ResepModel::findById($pdo, $id);
        if ($resep === null) {
            Response::error('Resep tidak ditemukan', 404);
            return;
        }

        if (!ResepPermissions::canModify($authUser, $resep)) {
            Response::error('Akses ditolak: Anda hanya boleh menghapus resep milik sendiri', 403);
            return;
        }

        ResepModel::delete($pdo, $id);
        Response::json([
            'status' => 'success',
            'message' => 'Resep berhasil dihapus',
        ], 200);
    }
}
