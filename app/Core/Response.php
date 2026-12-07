<?php

declare(strict_types=1);

namespace App\Core;

/**
 * HTTP response with the caching rules from PLAN 15.7:
 *  - public HTML: "public, max-age=0, must-revalidate" + ETag → fast 304s
 *  - admin, forms, API, thank-you: "no-store, private"
 * Security headers and a per-request CSP nonce (PLAN 17) are added here.
 */
final class Response
{
    public const CACHE_PUBLIC = 'public';
    public const CACHE_PRIVATE = 'private';

    private static ?string $nonce = null;
    private array $headers = [];

    public function __construct(
        public string $body = '',
        public int $status = 200,
        public string $cache = self::CACHE_PRIVATE,
    ) {
    }

    /** Per-request nonce for inline <script> tags (JSON-LD, speculation rules…). */
    public static function nonce(): string
    {
        return self::$nonce ??= rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
    }

    public static function html(string $body, int $status = 200, string $cache = self::CACHE_PUBLIC): self
    {
        return (new self($body, $status, $cache))->header('Content-Type', 'text/html; charset=utf-8');
    }

    public static function json(array $data, int $status = 200): self
    {
        return (new self((string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $status))
            ->header('Content-Type', 'application/json; charset=utf-8');
    }

    public static function redirect(string $to, int $status = 302): self
    {
        return (new self('', $status))->header('Location', $to);
    }

    public function header(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function send(): void
    {
        if (headers_sent()) {
            echo $this->body;
            return;
        }

        http_response_code($this->status);
        $this->securityHeaders();

        if ($this->cache === self::CACHE_PUBLIC && $this->status === 200) {
            $etag = '"' . substr(hash('xxh128', $this->body), 0, 20) . '"';
            header('Cache-Control: public, max-age=0, must-revalidate');
            header('ETag: ' . $etag);
            header('Vary: Accept-Encoding');
            // Apache's mod_brotli/mod_deflate append -br/-gzip to the ETag; ignore that suffix.
            $sent = (string) preg_replace('/-(br|gzip)"$/', '"', trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')));
            if ($sent === $etag) {
                http_response_code(304);
                return;
            }
        } else {
            header('Cache-Control: no-store, private');
        }

        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
            echo $this->body;
        }
    }

    private function securityHeaders(): void
    {
        $nonce = self::nonce();
        $csp = [
            "default-src 'self'",
            "script-src 'self' 'nonce-$nonce'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: https://i.ytimg.com",
            "font-src 'self'",
            "connect-src 'self'",
            "frame-src 'self' https://www.youtube-nocookie.com https://www.google.com",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ];
        header('Content-Security-Policy: ' . implode('; ', $csp));
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('X-Frame-Options: SAMEORIGIN');
        if (config('app.env') === 'production') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
        header_remove('X-Powered-By');
    }
}
