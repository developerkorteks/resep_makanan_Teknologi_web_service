<?php
/**
 * Views untuk Auth & User Management (mirip DRF APIView).
 */
class UserViews
{
    public static function register(Request $request): void
    {
        $check = UserSerializer::validateRegister($request->body);
        if (!$check['valid']) {
            Response::error('Validasi pendaftaran gagal', 422, $check['errors']);
            return;
        }

        $pdo = Database::getConnection();
        $data = $check['data'];

        if (UserModel::existsUsernameOrEmail($pdo, $data['username'], $data['email'])) {
            Response::error('Username atau email sudah terdaftar', 409);
            return;
        }

        $created = UserModel::create($pdo, $data);
        Response::json([
            'status' => 'success',
            'message' => 'Pendaftaran berhasil',
            'data' => UserSerializer::serialize($created),
        ], 201);
    }

    public static function login(Request $request): void
    {
        $check = UserSerializer::validateLogin($request->body);
        if (!$check['valid']) {
            Response::error('Username dan password wajib diisi', 422, $check['errors']);
            return;
        }

        $pdo = Database::getConnection();
        $username = $check['data']['username'];
        $password = $check['data']['password'];

        if (RateLimiter::isBlocked($pdo, $request->ip, $username)) {
            Response::error('Terlalu banyak percobaan login gagal. Coba lagi dalam 5 menit.', 429);
            return;
        }

        $user = UserModel::findByUsername($pdo, $username);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            RateLimiter::recordFailure($pdo, $request->ip, $username);
            // Pesan gagal login seragam (F3)
            Response::error('Username atau password salah', 401);
            return;
        }

        RateLimiter::clear($pdo, $request->ip, $username);
        $token = JwtAuth::encode($user);

        // Set user di request agar log_api mencatat username yang berhasil login
        $request->user = [
            'sub' => (int)$user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
        ];

        Response::json([
            'status' => 'success',
            'message' => 'Login berhasil',
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => min(3600, max(1, (int)envValue('JWT_EXP_SECONDS', 3600))),
            'user' => UserSerializer::serialize($user),
        ], 200);
    }

    public static function me(Request $request): void
    {
        $authUser = JwtAuth::requireAuth($request);
        $pdo = Database::getConnection();
        $user = UserModel::findById($pdo, (int)$authUser['sub']);

        if ($user === null) {
            Response::error('Pengguna tidak ditemukan', 404);
            return;
        }

        Response::json([
            'status' => 'success',
            'data' => UserSerializer::serialize($user),
        ], 200);
    }

    public static function listUsers(Request $request): void
    {
        UserPermissions::requireAdmin($request);

        $page = max(1, (int)($request->query['page'] ?? 1));
        $limit = min(50, max(1, (int)($request->query['limit'] ?? 10)));

        $pdo = Database::getConnection();
        $result = UserModel::paginate($pdo, $page, $limit);

        Response::json([
            'status' => 'success',
            'data' => array_map([UserSerializer::class, 'serialize'], $result['items']),
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $result['total'],
                'total_pages' => (int)ceil($result['total'] / $limit),
            ],
        ], 200);
    }

    public static function updateUserRole(Request $request, array $params): void
    {
        UserPermissions::requireAdmin($request);

        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            Response::error('ID pengguna tidak valid', 400);
            return;
        }

        $check = UserSerializer::validateRoleUpdate($request->body);
        if (!$check['valid']) {
            Response::error('Validasi role gagal', 422, $check['errors']);
            return;
        }

        $pdo = Database::getConnection();
        $existing = UserModel::findById($pdo, $id);
        if ($existing === null) {
            Response::error('Pengguna tidak ditemukan', 404);
            return;
        }

        $updated = UserModel::updateRole($pdo, $id, $check['role']);
        Response::json([
            'status' => 'success',
            'message' => 'Role pengguna berhasil diperbarui',
            'data' => UserSerializer::serialize($updated),
        ], 200);
    }
}
