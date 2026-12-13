<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Url;
use App\Helpers\View;

abstract class BaseController
{
    public function __construct(protected readonly array $config)
    {
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . Url::to($path));
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['_flash_' . $type] = $message;
    }

    protected function consumeFlashes(): array
    {
        $flashes = [];
        foreach (['success', 'error', 'info'] as $type) {
            $key = '_flash_' . $type;
            if (!empty($_SESSION[$key])) {
                $flashes[$type] = (string) $_SESSION[$key];
                unset($_SESSION[$key]);
            }
        }
        return $flashes;
    }

    protected function renderAuth(string $template, array $data = []): void
    {
        View::render($template, array_merge([
            'appName' => $this->config['app']['name'],
            'templeWebsiteUrl' => $this->config['portal']['temple_website_url'],
            'flashes' => $this->consumeFlashes(),
            'googleEnabled' => !empty($this->config['google']['client_id']) && !empty($this->config['google']['client_secret']),
        ], $data), 'auth');
    }

    protected function renderPortal(string $template, array $user, string $activeNav, array $data = []): void
    {
        View::render($template, array_merge([
            'appName' => $this->config['app']['name'],
            'templeWebsiteUrl' => $this->config['portal']['temple_website_url'],
            'user' => $user,
            'activeNav' => $activeNav,
            'flashes' => $this->consumeFlashes(),
        ], $data), 'portal');
    }
}
