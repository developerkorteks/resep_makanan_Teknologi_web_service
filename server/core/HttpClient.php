<?php
/**
 * HTTP Client berbasis PHP cURL untuk API Pihak Ketiga (F6).
 * Wajib timeout <= 5 detik.
 */
class HttpClient
{
    public static function getJson(string $url, int $timeoutSeconds = 5): array
    {
        $timeout = min(5, max(1, (int)envValue('EXTERNAL_API_TIMEOUT', $timeoutSeconds)));
        $start = microtime(true);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'User-Agent: KomunitasResepAPI-23670010/1.0',
            ],
        ]);

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $durationMs = (int)round((microtime(true) - $start) * 1000);

        if ($errno !== 0 || $raw === false) {
            return [
                'ok' => false,
                'status' => 0,
                'data' => null,
                'error' => $err !== '' ? $err : 'Gagal menghubungi layanan eksternal',
                'duration_ms' => $durationMs,
            ];
        }

        $decoded = json_decode($raw, true);
        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            return [
                'ok' => false,
                'status' => $status,
                'data' => null,
                'error' => "Respons eksternal tidak valid (HTTP {$status})",
                'duration_ms' => $durationMs,
            ];
        }

        return [
            'ok' => true,
            'status' => $status,
            'data' => $decoded,
            'error' => null,
            'duration_ms' => $durationMs,
        ];
    }
}
