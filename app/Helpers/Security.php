<?php
declare(strict_types=1);

namespace App\Helpers;

final class Security
{
    public static function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function randomToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function hashToken(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }

    public static function hashPassword(string $plainPassword): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
        $hash = password_hash($plainPassword, $algo);
        if ($hash === false) {
            throw new \RuntimeException('Failed to hash password securely.');
        }
        return $hash;
    }

    public static function verifyPassword(string $plainPassword, ?string $hash): bool
    {
        if ($hash === null || $hash === '') {
            return false;
        }
        return password_verify($plainPassword, $hash);
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = self::randomToken(32);
        }
        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        if (!is_string($token) || !is_string($sessionToken) || $sessionToken === '' || $token === '') {
            return false;
        }
        return hash_equals($sessionToken, $token);
    }

    public static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }
        return isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443;
    }

    public static function sendSecurityHeaders(string $eventsIframeUrl, bool $allowSelfFrame = false): void
    {
        if (headers_sent()) {
            return;
        }

        $parsed = parse_url($eventsIframeUrl);
        $frameOrigins = ['https://form.jotform.com', 'https://*.jotform.com'];
        if (isset($parsed['scheme'], $parsed['host'])) {
            $origin = $parsed['scheme'] . '://' . $parsed['host'];
            if (isset($parsed['port'])) {
                $origin .= ':' . $parsed['port'];
            }
            array_unshift($frameOrigins, $origin);
        }

        $frameSrc       = implode(' ', array_unique($frameOrigins));
        $frameAncestors = $allowSelfFrame ? "'self'" : "'none'";

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "img-src 'self' data: https:",
            "font-src 'self' data: https://fonts.gstatic.com",
            "connect-src 'self'",
            "frame-src " . $frameSrc,
            "frame-ancestors " . $frameAncestors,
            "base-uri 'self'",
            "form-action 'self' https://accounts.google.com https://submit.jotform.com",
        ]);

        header('Content-Security-Policy: ' . $csp);
        header('X-Frame-Options: ' . ($allowSelfFrame ? 'SAMEORIGIN' : 'DENY'));
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function logError(string $message, ?\Throwable $exception = null): void
    {
        $logDir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }
        $line = sprintf(
            "[%s UTC] %s%s\n",
            gmdate('Y-m-d H:i:s'),
            $message,
            $exception ? ' | ' . get_class($exception) . ': ' . $exception->getMessage() : ''
        );
        @file_put_contents($logDir . '/app.log', $line, FILE_APPEND | LOCK_EX);
    }
}