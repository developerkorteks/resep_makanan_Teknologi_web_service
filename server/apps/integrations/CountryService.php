<?php
/**
 * Service REST Countries (F6) dengan pengolahan data & fallback cache.
 */
class CountryService
{
    public static function getByCountryName(PDO $pdo, string $countryName): array
    {
        $name = trim($countryName) !== '' ? trim($countryName) : 'Indonesia';
        $cacheKey = 'country_' . strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', $name));
        $url = 'https://restcountries.com/v3.1/name/' . rawurlencode($name) . '?fullText=true&fields=name,capital,region,subregion,population,currencies,flags';

        $res = HttpClient::getJson($url, 5);
        if (!$res['ok']) {
            // Coba pencarian non-fullText jika gagal
            $urlFallback = 'https://restcountries.com/v3.1/name/' . rawurlencode($name) . '?fields=name,capital,region,subregion,population,currencies,flags';
            $res = HttpClient::getJson($urlFallback, 5);
        }

        if ($res['ok'] && is_array($res['data']) && isset($res['data'][0])) {
            $c = $res['data'][0];
            $currencies = [];
            if (isset($c['currencies']) && is_array($c['currencies'])) {
                foreach ($c['currencies'] as $code => $info) {
                    $currencies[] = $code . ' (' . ($info['name'] ?? '') . ')';
                }
            }

            $processed = [
                'nama_umum' => $c['name']['common'] ?? $name,
                'nama_resmi' => $c['name']['official'] ?? $name,
                'ibu_kota' => $c['capital'][0] ?? '-',
                'wilayah' => trim(($c['region'] ?? '') . ' / ' . ($c['subregion'] ?? ''), ' /'),
                'populasi' => (int)($c['population'] ?? 0),
                'mata_uang' => implode(', ', $currencies),
                'bendera_png' => $c['flags']['png'] ?? null,
                'bendera_svg' => $c['flags']['svg'] ?? null,
            ];

            self::saveCache($pdo, $cacheKey, $processed);

            return [
                'ok' => true,
                'cached' => false,
                'data' => $processed,
                'log_note' => "External API [REST Countries]: OK ({$res['duration_ms']}ms)",
            ];
        }

        $cached = self::getCache($pdo, $cacheKey);
        if ($cached !== null) {
            return [
                'ok' => true,
                'cached' => true,
                'data' => $cached,
                'log_note' => "External API [REST Countries]: GAGAL ({$res['error']}), fallback cache digunakan",
            ];
        }

        return [
            'ok' => false,
            'cached' => false,
            'data' => null,
            'error' => $res['error'] ?? 'Layanan REST Countries sedang tidak tersedia',
            'log_note' => "External API [REST Countries]: GAGAL ({$res['error']})",
        ];
    }

    private static function saveCache(PDO $pdo, string $key, array $data): void
    {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO api_cache (cache_key, payload_json, updated_at)
                 VALUES (:k, :p, NOW())
                 ON DUPLICATE KEY UPDATE payload_json = VALUES(payload_json), updated_at = NOW()'
            );
            $stmt->execute([
                ':k' => substr($key, 0, 120),
                ':p' => json_encode($data, JSON_UNESCAPED_UNICODE),
            ]);
        } catch (Throwable) {
        }
    }

    private static function getCache(PDO $pdo, string $key): ?array
    {
        try {
            $stmt = $pdo->prepare('SELECT payload_json FROM api_cache WHERE cache_key = :k LIMIT 1');
            $stmt->execute([':k' => substr($key, 0, 120)]);
            $row = $stmt->fetch();
            if (!$row) {
                return null;
            }
            $decoded = json_decode($row['payload_json'], true);
            return is_array($decoded) ? $decoded : null;
        } catch (Throwable) {
            return null;
        }
    }
}
