<?php
/**
 * Dev Router untuk PHP Built-in Server:
 * php -S 127.0.0.1:8080 server/router_dev.php
 */
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$root = dirname(__DIR__);

if ($uri === '/docs') {
    header('Location: /docs/');
    exit;
}
if ($uri === '/client') {
    header('Location: /client/index.html');
    exit;
}

foreach (['/docs/', '/client/'] as $prefix) {
    if (str_starts_with($uri, $prefix)) {
        $rel = ltrim($uri, '/');
        if (str_ends_with($rel, '/')) {
            $rel .= 'index.html';
        }
        $file = realpath($root . '/' . $rel);
        if ($file !== false && str_starts_with($file, $root) && is_file($file)) {
            $ext = pathinfo($file, PATHINFO_EXTENSION);
            $mimeMap = [
                'html' => 'text/html; charset=utf-8',
                'css'  => 'text/css; charset=utf-8',
                'js'   => 'application/javascript; charset=utf-8',
                'yaml' => 'application/yaml; charset=utf-8',
                'yml'  => 'application/yaml; charset=utf-8',
                'json' => 'application/json; charset=utf-8',
                'png'  => 'image/png',
                'svg'  => 'image/svg+xml',
            ];
            if (isset($mimeMap[$ext])) {
                header('Content-Type: ' . $mimeMap[$ext]);
            }
            readfile($file);
            exit;
        }
    }
}

require __DIR__ . '/public/index.php';
