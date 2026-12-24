<?php
/**
 * Middleware CORS & Auto-Logging ke tabel log_api (F5).
 * Password dan token tidak pernah dicatat.
 */
class Middleware
{
    public static function handleCors(): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    public static function logRequest(Request $request, float $startTime): void
    {
        try {
            $pdo = Database::getConnection();
            $durasiMs = (int)round((microtime(true) - $startTime) * 1000);
            $username = $request->user['username'] ?? null;

            $stmt = $pdo->prepare(
                'INSERT INTO log_api (waktu, method, path, status, ip, username, durasi_ms, keterangan)
                 VALUES (NOW(), :method, :path, :status, :ip, :username, :durasi_ms, :keterangan)'
            );
            $stmt->execute([
                ':method'     => $request->method,
                ':path'       => substr($request->path, 0, 255),
                ':status'     => Response::$lastStatus,
                ':ip'         => substr($request->ip, 0, 45),
                ':username'   => $username !== null ? substr((string)$username, 0, 60) : null,
                ':durasi_ms'  => max(0, $durasiMs),
                ':keterangan' => Response::$logNote !== null ? substr(Response::$logNote, 0, 255) : null,
            ]);
        } catch (Throwable) {
            // Jangan gagalkan respons utama jika logging DB bermasalah
        }
    }
}
