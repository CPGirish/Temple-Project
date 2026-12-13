<?php
declare(strict_types=1);

namespace App\Helpers;

final class Url
{
    private static string $appUrl = '';
    private static string $basePath = '';

    public static function init(string $appUrl, string $basePath = ''): void
    {
        self::$appUrl = rtrim($appUrl, '/');
        self::$basePath = $basePath === '/' ? '' : rtrim($basePath, '/');
    }

    public static function basePath(): string
    {
        return self::$basePath;
    }

    public static function to(string $path = '/'): string
    {
        $normalized = '/' . ltrim($path, '/');
        return self::$basePath . $normalized;
    }

    public static function full(string $path = '/'): string
    {
        return self::$appUrl . '/' . ltrim($path, '/');
    }

    public static function asset(string $path): string
    {
        return self::to('assets/' . ltrim($path, '/'));
    }

    public static function currentPath(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        if (self::$basePath !== '' && str_starts_with($path, self::$basePath)) {
            $path = substr($path, strlen(self::$basePath)) ?: '/';
        }

        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }
}
