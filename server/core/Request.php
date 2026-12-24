<?php
/**
 * Pembungkus HTTP Request ala Django/DRF Request.
 */
class Request
{
    public string $method;
    public string $path;
    public array $query;
    public array $body;
    public ?string $rawBody = null;
    public bool $invalidJson = false;
    public string $ip;
    public ?array $user = null;
    public ?string $bearerToken = null;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $parsedPath = parse_url($uri, PHP_URL_PATH);
        $this->path = $parsedPath !== false && $parsedPath !== null ? rtrim($parsedPath, '/') : '';
        if ($this->path === '') {
            $this->path = '/';
        }

        $this->query = $_GET ?? [];
        $this->ip = $this->resolveIp();
        $this->bearerToken = $this->extractBearerToken();
        $this->body = $this->parseBody();
    }

    private function resolveIp(): string
    {
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if ($forwarded !== '') {
            $parts = explode(',', $forwarded);
            return trim($parts[0]);
        }
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    private function extractBearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($header === '' && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            foreach ($headers as $k => $v) {
                if (strtolower($k) === 'authorization') {
                    $header = $v;
                    break;
                }
            }
        }
        if (preg_match('/^Bearer\s+(.+)$/i', trim($header), $m)) {
            return trim($m[1]);
        }
        return null;
    }

    private function parseBody(): array
    {
        if (!in_array($this->method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return [];
        }

        $raw = file_get_contents('php://input');
        $this->rawBody = $raw !== false ? $raw : '';
        if (trim($this->rawBody) === '') {
            return $_POST ?? [];
        }

        $decoded = json_decode($this->rawBody, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            $this->invalidJson = true;
            return [];
        }
        return $decoded;
    }
}
