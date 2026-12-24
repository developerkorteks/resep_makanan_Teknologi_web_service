<?php
/**
 * Rate Limiter untuk endpoint login (F3).
 * Maksimal 5 percobaan gagal dalam 5 menit per kombinasi IP + username.
 */
class RateLimiter
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 300;

    public static function isBlocked(PDO $pdo, string $ip, string $username): bool
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) AS cnt FROM login_attempts
             WHERE ip_address = :ip AND username = :username
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL :win SECOND)'
        );
        $stmt->bindValue(':ip', $ip, PDO::PARAM_STR);
        $stmt->bindValue(':username', $username, PDO::PARAM_STR);
        $stmt->bindValue(':win', self::WINDOW_SECONDS, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        return ((int)($row['cnt'] ?? 0)) >= self::MAX_ATTEMPTS;
    }

    public static function recordFailure(PDO $pdo, string $ip, string $username): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO login_attempts (ip_address, username, attempted_at) VALUES (:ip, :username, NOW())'
        );
        $stmt->execute([
            ':ip' => $ip,
            ':username' => $username,
        ]);
    }

    public static function clear(PDO $pdo, string $ip, string $username): void
    {
        $stmt = $pdo->prepare(
            'DELETE FROM login_attempts WHERE ip_address = :ip AND username = :username'
        );
        $stmt->execute([
            ':ip' => $ip,
            ':username' => $username,
        ]);
    }
}
