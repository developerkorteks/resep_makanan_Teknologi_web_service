<?php
$startTime = microtime(true);

require_once __DIR__ . '/../config/env.php';
loadEnv(__DIR__ . '/../../.env');
require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../core/Request.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/JwtAuth.php';
require_once __DIR__ . '/../core/Middleware.php';
require_once __DIR__ . '/../core/RateLimiter.php';
require_once __DIR__ . '/../core/HttpClient.php';
require_once __DIR__ . '/../core/Router.php';

// Load Apps (mirip INSTALLED_APPS di Django)
require_once __DIR__ . '/../apps/users/UserModel.php';
require_once __DIR__ . '/../apps/users/UserSerializer.php';
require_once __DIR__ . '/../apps/users/UserPermissions.php';
require_once __DIR__ . '/../apps/users/UserViews.php';
require_once __DIR__ . '/../apps/resep/ResepModel.php';
require_once __DIR__ . '/../apps/resep/ResepSerializer.php';
require_once __DIR__ . '/../apps/resep/ResepPermissions.php';
require_once __DIR__ . '/../apps/resep/ResepViews.php';
require_once __DIR__ . '/../apps/ulasan/UlasanModel.php';
require_once __DIR__ . '/../apps/ulasan/UlasanSerializer.php';
require_once __DIR__ . '/../apps/ulasan/UlasanPermissions.php';
require_once __DIR__ . '/../apps/ulasan/UlasanViews.php';
require_once __DIR__ . '/../apps/logs/LogModel.php';
require_once __DIR__ . '/../apps/logs/LogViews.php';
require_once __DIR__ . '/../apps/integrations/MealDbService.php';
require_once __DIR__ . '/../apps/integrations/CountryService.php';
require_once __DIR__ . '/../apps/integrations/IntegrationViews.php';

require_once __DIR__ . '/../config/urls.php';

Middleware::handleCors();

$request = new Request();
JwtAuth::authenticate($request);

$router = new Router();
registerRoutes($router);

try {
    $router->dispatch($request);
} catch (Throwable $e) {
    $msg = envValue('APP_DEBUG', 'false') === 'true'
        ? $e->getMessage()
        : 'Terjadi kesalahan internal server';
    Response::error($msg, 500, [], 'Server error: ' . $e->getMessage());
}

Middleware::logRequest($request, $startTime);
