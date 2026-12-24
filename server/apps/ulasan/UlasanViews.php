<?php
/**
 * Views Ulasan (Resource Kedua).
 */
class UlasanViews
{
    /**
     * GET /ulasan -> Menerapkan kepemilikan data (anggota hanya melihat miliknya, admin/moderator melihat semua).
     */
    public static function listMineOrAll(Request $request): void
    {
        $authUser = JwtAuth::requireAuth($request);
        $page = max(1, (int)($request->query['page'] ?? 1));
        $limit = min(50, max(1, (int)($request->query['limit'] ?? 10)));
        $q = trim((string)($request->query['q'] ?? ''));
        $sort = trim((string)($request->query['sort'] ?? 'terbaru'));

        $onlyUserId = UlasanPermissions::isPrivileged($authUser) ? null : (int)$authUser['sub'];

        $pdo = Database::getConnection();
        $result = UlasanModel::paginate($pdo, $page, $limit, null, $onlyUserId, $q, $sort);

        Response::json([
            'status' => 'success',
            'data' => array_map([UlasanSerializer::class, 'serialize'], $result['items']),
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $result['total'],
                'total_pages' => (int)ceil($result['total'] / $limit),
            ],
        ], 200);
    }

    /**
     * GET /resep/{id}/ulasan -> Daftar ulasan publik untuk suatu resep.
     */
    public static function listByResep(Request $request, array $params): void
    {
        $resepId = (int)($params['id'] ?? 0);
        if ($resepId <= 0) {
            Response::error('ID resep tidak valid', 400);
            return;
        }

        $pdo = Database::getConnection();
        if (ResepModel::findById($pdo, $resepId) === null) {
            Response::error('Resep tidak ditemukan', 404);
            return;
        }

        $page = max(1, (int)($request->query['page'] ?? 1));
        $limit = min(50, max(1, (int)($request->query['limit'] ?? 10)));
        $q = trim((string)($request->query['q'] ?? ''));
        $sort = trim((string)($request->query['sort'] ?? 'terbaru'));

        $result = UlasanModel::paginate($pdo, $page, $limit, $resepId, null, $q, $sort);

        Response::json([
            'status' => 'success',
            'data' => array_map([UlasanSerializer::class, 'serialize'], $result['items']),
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
        $authUser = JwtAuth::requireAuth($request);
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            Response::error('ID ulasan tidak valid', 400);
            return;
        }

        $pdo = Database::getConnection();
        $ulasan = UlasanModel::findById($pdo, $id);
        if ($ulasan === null) {
            Response::error('Ulasan tidak ditemukan', 404);
            return;
        }

        if (!UlasanPermissions::canAccess($authUser, $ulasan)) {
            Response::error('Akses ditolak: Anda hanya boleh melihat ulasan milik sendiri', 403);
            return;
        }

        Response::json([
            'status' => 'success',
            'data' => UlasanSerializer::serialize($ulasan),
        ], 200);
    }

    public static function create(Request $request, array $params = []): void
    {
        $authUser = JwtAuth::requireAuth($request);
        $resepIdFromPath = isset($params['id']) ? (int)$params['id'] : null;

        $check = UlasanSerializer::validateCreate($request->body, $resepIdFromPath);
        if (!$check['valid']) {
            Response::error('Validasi ulasan gagal', 422, $check['errors']);
            return;
        }

        $pdo = Database::getConnection();
        $data = $check['data'];

        if (ResepModel::findById($pdo, $data['resep_id']) === null) {
            Response::error('Resep tidak ditemukan', 404);
            return;
        }

        $created = UlasanModel::create(
            $pdo,
            $data['resep_id'],
            (int)$authUser['sub'],
            $data['rating'],
            $data['komentar']
        );

        Response::json([
            'status' => 'success',
            'message' => 'Ulasan berhasil ditambahkan',
            'data' => UlasanSerializer::serialize($created),
        ], 201);
    }

    public static function update(Request $request, array $params): void
    {
        $authUser = JwtAuth::requireAuth($request);
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            Response::error('ID ulasan tidak valid', 400);
            return;
        }

        $pdo = Database::getConnection();
        $ulasan = UlasanModel::findById($pdo, $id);
        if ($ulasan === null) {
            Response::error('Ulasan tidak ditemukan', 404);
            return;
        }

        if (!UlasanPermissions::canAccess($authUser, $ulasan)) {
            Response::error('Akses ditolak: Anda hanya boleh mengubah ulasan milik sendiri', 403);
            return;
        }

        $check = UlasanSerializer::validateUpdate($request->body);
        if (!$check['valid']) {
            Response::error('Validasi pembaruan ulasan gagal', 422, $check['errors']);
            return;
        }

        $updated = UlasanModel::update($pdo, $id, $check['data']);
        Response::json([
            'status' => 'success',
            'message' => 'Ulasan berhasil diperbarui',
            'data' => UlasanSerializer::serialize($updated),
        ], 200);
    }

    public static function destroy(Request $request, array $params): void
    {
        $authUser = JwtAuth::requireAuth($request);
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            Response::error('ID ulasan tidak valid', 400);
            return;
        }

        $pdo = Database::getConnection();
        $ulasan = UlasanModel::findById($pdo, $id);
        if ($ulasan === null) {
            Response::error('Ulasan tidak ditemukan', 404);
            return;
        }

        if (!UlasanPermissions::canAccess($authUser, $ulasan)) {
            Response::error('Akses ditolak: Anda hanya boleh menghapus ulasan milik sendiri', 403);
            return;
        }

        UlasanModel::delete($pdo, $id);
        Response::json([
            'status' => 'success',
            'message' => 'Ulasan berhasil dihapus',
        ], 200);
    }
}
