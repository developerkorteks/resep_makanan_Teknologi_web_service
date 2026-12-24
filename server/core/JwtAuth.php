<?php
/**
 * JWT HS256 Authentication (F3) ala DRF SimpleJWT.
 * Masa berlaku maksimal 1 jam (3600 detik).
 */
class JwtAuth
{
    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string|false
    {
        $remainder = strlen($data) % 4;
        if ($remainder !== 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'), true);
    }

    private static function getSecret(): string
    {
        $secret = (string)envValue('JWT_SECRET', '');
        if ($secret === '') {
            throw new RuntimeException('JWT_SECRET belum dikonfigurasi di .env');
        }
        return $secret;
    }

    public static function encode(array $user): string
    {
        $now = time();
        $ttl = (int)envValue('JWT_EXP_SECONDS', 3600);
        if ($ttl <= 0 || $ttl > 3600) {
            $ttl = 3600;
        }

        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $payload = [
            'sub'      => (int)$user['id'],
            'username' => $user['username'],
            'role'     => $user['role'],
            'iat'      => $now,
            'exp'      => $now + $ttl,
        ];

        $h64 = self::base64UrlEncode((string)json_encode($header));
        $p64 = self::base64UrlEncode((string)json_encode($payload));
        $sig = hash_hmac('sha256', "{$h64}.{$p64}", self::getSecret(), true);
        $s64 = self::base64UrlEncode($sig);

        return "{$h64}.{$p64}.{$s64}";
    }

    public static function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$h64, $p64, $s64] = $parts;
        $sig = self::base64UrlDecode($s64);
        if ($sig === false) {
            return null;
        }

        $expected = hash_hmac('sha256', "{$h64}.{$p64}", self::getSecret(), true);
        if (!hash_equals($expected, $sig)) {
            return null;
        }

        $payloadJson = self::base64UrlDecode($p64);
        if ($payloadJson === false) {
            return null;
        }

        $payload = json_decode($payloadJson, true);
        if (!is_array($payload)) {
            return null;
        }

        if (!isset($payload['exp']) || time() >= (int)$payload['exp']) {
            return null;
        }

        return $payload;
    }

    public static function authenticate(Request $request): ?array
    {
        if ($request->bearerToken === null) {
            return null;
        }
        $payload = self::decode($request->bearerToken);
        if ($payload === null) {
            return null;
        }
        $request->user = $payload;
        return $payload;
    }

    public static function requireAuth(Request $request): array
    {
        $user = self::authenticate($request);
        if ($user === null) {
            Response::error('Token tidak ada, tidak valid, atau sudah kedaluwarsa', 401);
            exit;
        }
        return $user;
    }
}
