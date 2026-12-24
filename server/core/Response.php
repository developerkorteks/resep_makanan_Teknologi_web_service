<?php
/**
 * Helper HTTP JSON Response ala DRF Response.
 */
class Response
{
    public static int $lastStatus = 200;
    public static ?string $logNote = null;

    public static function json(array $data, int $status = 200, ?string $logNote = null): void
    {
        self::$lastStatus = $status;
        if ($logNote !== null) {
            self::$logNote = $logNote;
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function error(string $message, int $status = 400, array $errors = [], ?string $logNote = null): void
    {
        $payload = [
            'status' => 'error',
            'message' => $message,
        ];
        if (!empty($errors)) {
            $payload['errors'] = $errors;
        }
        self::json($payload, $status, $logNote);
    }
}
