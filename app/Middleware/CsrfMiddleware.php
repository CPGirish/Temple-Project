<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Security;
use App\Helpers\View;

final class CsrfMiddleware
{
    public function handle(): bool
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method !== 'POST') {
            return true;
        }

        $token = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!Security::verifyCsrfToken(is_string($token) ? $token : null)) {
            http_response_code(403);
            View::render('errors/403', [
                'pageTitle' => 'Security Check Failed',
                'errorMessage' => 'Your form session expired or failed security verification. Please go back, refresh the page, and try again.',
            ]);
            return false;
        }

        return true;
    }
}
