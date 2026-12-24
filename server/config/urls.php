<?php
/**
 * Konfigurasi URL routing global (mirip root urls.py di Django).
 */
function registerRoutes(Router $router): void
{
    $router->add('GET', '/', function (Request $req) {
        Response::json([
            'status' => 'ok',
            'app' => 'Komunitas Resep API',
            'author' => 'NABIL ULIL ALBAB (23670010)',
            'docs' => '/docs',
            'client' => '/client',
        ]);
    });

    $router->add('GET', '/health', function (Request $req) {
        $pdo = Database::getConnection();
        $row = $pdo->query('SELECT COUNT(*) AS total_users FROM users')->fetch();
        Response::json([
            'status' => 'ok',
            'db_connected' => true,
            'seeded_users' => (int)($row['total_users'] ?? 0),
        ]);
    });

    // F1, F2, F3: Auth & Users
    $router->add('POST', '/auth/register', [UserViews::class, 'register']);
    $router->add('POST', '/auth/login', [UserViews::class, 'login']);
    $router->add('GET', '/auth/me', [UserViews::class, 'me']);
    $router->add('GET', '/users', [UserViews::class, 'listUsers']);
    $router->add('PATCH', '/users/{id}/role', [UserViews::class, 'updateUserRole']);

    // F4: Resource Utama (/resep)
    $router->add('GET', '/resep', [ResepViews::class, 'list']);
    $router->add('GET', '/resep/{id}', [ResepViews::class, 'detail']);
    $router->add('POST', '/resep', [ResepViews::class, 'create']);
    $router->add('PUT', '/resep/{id}', [ResepViews::class, 'update']);
    $router->add('PATCH', '/resep/{id}', [ResepViews::class, 'update']);
    $router->add('DELETE', '/resep/{id}', [ResepViews::class, 'destroy']);

    // F4 & F2: Resource Kedua (/ulasan + /resep/{id}/ulasan)
    $router->add('GET', '/ulasan', [UlasanViews::class, 'listMineOrAll']);
    $router->add('POST', '/ulasan', [UlasanViews::class, 'create']);
    $router->add('GET', '/ulasan/{id}', [UlasanViews::class, 'detail']);
    $router->add('PUT', '/ulasan/{id}', [UlasanViews::class, 'update']);
    $router->add('PATCH', '/ulasan/{id}', [UlasanViews::class, 'update']);
    $router->add('DELETE', '/ulasan/{id}', [UlasanViews::class, 'destroy']);
    $router->add('GET', '/resep/{id}/ulasan', [UlasanViews::class, 'listByResep']);
    $router->add('POST', '/resep/{id}/ulasan', [UlasanViews::class, 'create']);

    // F5: Logs (Khusus Admin)
    $router->add('GET', '/logs', [LogViews::class, 'list']);

    // F6: Integrasi API Pihak Ketiga (TheMealDB & REST Countries)
    $router->add('GET', '/integrations/inspirasi', [IntegrationViews::class, 'inspirasi']);
    $router->add('GET', '/resep/{id}/info-negara', [IntegrationViews::class, 'infoNegaraResep']);
}
