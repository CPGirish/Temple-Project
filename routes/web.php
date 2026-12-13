<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\FamilyController;
use App\Controllers\GoogleAuthController;
use App\Controllers\ProfileController;
use App\Controllers\SevaController;
use App\Helpers\Router;
use App\Helpers\Url;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Services\SessionService;

return static function (
    Router $router,
    SessionService $sessionService,
    AuthMiddleware $authMw,
    CsrfMiddleware $csrfMw,
    AuthController $authController,
    GoogleAuthController $googleController,
    DashboardController $dashboardController,
    SevaController $sevaController,
    FamilyController $familyController,
    ProfileController $profileController
): void {
    $csrf = static fn (): bool => $csrfMw->handle();
    $auth = static fn (): bool => $authMw->handle();

    // Root redirect: authenticated -> /dashboard, unauthenticated -> /login
    $router->get('/', static function () use ($sessionService): void {
        if ($sessionService->authenticateRequest() !== null) {
            header('Location: ' . Url::to('/dashboard'));
            return;
        }
        header('Location: ' . Url::to('/login'));
    });

    // Public authentication routes
    $router->get('/login', [$authController, 'showLogin']);
    $router->post('/login', [$authController, 'handleLogin'], [$csrf]);

    $router->get('/register', [$authController, 'showRegister']);
    $router->post('/register', [$authController, 'handleRegister'], [$csrf]);

    $router->get('/auth/google', [$googleController, 'start']);
    $router->get('/auth/google/callback', [$googleController, 'callback']);

    $router->get('/complete-profile', [$googleController, 'showCompleteProfile']);
    $router->post('/complete-profile', [$googleController, 'handleCompleteProfile'], [$csrf]);

    $router->get('/forgot-password', [$authController, 'showForgotPassword']);
    $router->post('/forgot-password', [$authController, 'handleForgotPassword'], [$csrf]);

    $router->get('/reset-password', [$authController, 'showResetPassword']);
    $router->post('/reset-password', [$authController, 'handleResetPassword'], [$csrf]);

    // Authenticated Devotee Portal routes
    $router->get('/dashboard', [$dashboardController, 'index'], [$auth]);

    $router->get('/book-seva', [$sevaController, 'index'], [$auth]);
    $router->post('/book-seva/review', [$sevaController, 'review'], [$auth, $csrf]);
    $router->post('/book-seva/submit', [$sevaController, 'submit'], [$auth, $csrf]);

    $router->get('/my-family', [$familyController, 'index'], [$auth]);
    $router->post('/my-family/add', [$familyController, 'add'], [$auth, $csrf]);
    $router->post('/my-family/remove', [$familyController, 'remove'], [$auth, $csrf]);

    $router->get('/profile', [$profileController, 'index'], [$auth]);
    $router->post('/profile/update', [$profileController, 'update'], [$auth, $csrf]);
    $router->post('/profile/change-password', [$profileController, 'changePassword'], [$auth, $csrf]);

    $router->post('/logout', [$authController, 'handleLogout'], [$auth, $csrf]);
};
