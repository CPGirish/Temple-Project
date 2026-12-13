<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Url;
use App\Services\SessionService;

final class AuthMiddleware
{
    public function __construct(private readonly SessionService $sessionService)
    {
    }

    public function handle(): bool
    {
        $user = $this->sessionService->authenticateRequest();
        if ($user === null) {
            $_SESSION['_flash_info'] = 'Please sign in to access the Devotee Portal.';
            header('Location: ' . Url::to('/login'));
            return false;
        }

        return true;
    }
}
