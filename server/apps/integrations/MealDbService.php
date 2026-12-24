<?php
/**
 * Service TheMealDB (F6) dengan pengolahan data & fallback cache.
 */
class MealDbService
{
    public static function search(PDO $pdo, string $query): array
    {
        $q = trim($query) !== '' ? trim($query) : 'Rendang';
        $apiKey = (string)envValue('THEMEALDB_API_KEY', '1');
        $cacheKey = 'themealdb_' . strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', $q));
        $url = 'https://www.themealdb.com/api/json/v1/' . urlencode($apiKey) . '/search.php?s=' . urlencode($q);

        $res = HttpClient::getJson($url, 5);

        if ($res['ok'] && is_array($res['data'])) {
            $rawMeals = $res['data']['meals'] ?? [];
            $items = [];
            if (is_array($rawMeals)) {
                foreach (array_slice($rawMeals, 0, 6) as $m) {
                    $instruksi = (string)($m['strInstructions'] ?? '');
                    $items[] = [
                        'id_meal' => $m['idMeal'] ?? null,
                        'nama' => $m['strMeal'] ?? '',
                        'kategori' => $m['strCategory'] ?? '',
                        'asal_negara' => $m['strArea'] ?? '',
                        'foto' => $m['strMealThumb'] ?? '',
                        'ringkasan_langkah' => mb_substr($instruksi, 0, 220) . (mb_strlen($instruksi) > 220 ? '...' : ''),
                        'sumber_youtube' => $m['strYoutube'] ?? null,
                    ];
                }
            }

            self::saveCache($pdo, $cacheKey, $items);

            return [
                'ok' => true,
                'cached' => false,
                'data' => $items,
                'log_note' => "External API [TheMealDB]: OK ({$res['duration_ms']}ms)",
            ];
        }

        // Fallback ke cache jika layanan eksternal gagal/timeout
        $cached = self::getCache($pdo, $cacheKey);
        if ($cached !== null) {
            return [
                'ok' => true,
                'cached' => true,
                'data' => $cached,
                'log_note' => "External API [TheMealDB]: GAGAL ({$res['error']}), fallback cache digunakan",
            ];
        }

        return [
            'ok' => false,
            'cached' => false,
            'data' => [],
            'error' => $res['error'] ?? 'Layanan TheMealDB sedang tidak tersedia',
            'log_note' => "External API [TheMealDB]: GAGAL ({$res['error']})",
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
