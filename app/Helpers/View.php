<?php
declare(strict_types=1);

namespace App\Helpers;

final class View
{
    public static function render(string $template, array $data = [], ?string $layout = null): void
    {
        $viewsPath = dirname(__DIR__) . '/Views';
        $templateFile = $viewsPath . '/' . ltrim($template, '/') . '.php';

        if (!is_file($templateFile)) {
            throw new \RuntimeException('View template not found: ' . $template);
        }

        $e = static fn (?string $v): string => Security::escape($v);
        $url = static fn (string $path = '/'): string => Url::to($path);
        $asset = static fn (string $path): string => Url::asset($path);
        $csrfToken = Security::csrfToken();

        extract($data, EXTR_SKIP);

        ob_start();
        require $templateFile;
        $content = ob_get_clean();

        if ($layout !== null) {
            $layoutFile = $viewsPath . '/layouts/' . ltrim($layout, '/') . '.php';
            if (!is_file($layoutFile)) {
                throw new \RuntimeException('Layout not found: ' . $layout);
            }
            require $layoutFile;
            return;
        }

        echo $content;
    }
}
