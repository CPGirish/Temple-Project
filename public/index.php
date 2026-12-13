<?php
declare(strict_types=1);

use App\Controllers\AdminPoojaController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\FamilyController;
use App\Controllers\GoogleAuthController;
use App\Controllers\ProfileController;
use App\Controllers\SevaController;
use App\Controllers\UpcomingSevaController;
use App\Helpers\Database;
use App\Helpers\Router;
use App\Helpers\Security;
use App\Helpers\Url;
use App\Helpers\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RateLimitMiddleware;
use App\Models\AuditLog;
use App\Models\AuthProvider;
use App\Models\FamilyMember;
use App\Models\PasswordResetToken;
use App\Models\RememberToken;
use App\Models\SevaRequest;
use App\Models\SevaService;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AuthService;
use App\Services\GoogleOAuthService;
use App\Services\MailService;
use App\Services\PasswordResetService;
use App\Services\SessionService;

$rootPath = dirname(__DIR__);
$autoloadFile = $rootPath . '/vendor/autoload.php';

if (!is_file($autoloadFile)) {
    http_response_code(503);
    echo 'Application dependencies are not installed. Please run composer install and consult DEPLOYMENT.md.';
    exit;
}

require_once $autoloadFile;

try {
    $config = require $rootPath . '/config/app.php';
    $templeConfig = require $rootPath . '/config/temple.php';
    $nakshatras = require $rootPath . '/config/nakshatras.php';
    $jotformConfigFile = $rootPath . '/config/jotform.php';
    $jotformConfig = is_file($jotformConfigFile) ? require $jotformConfigFile : [];

    if ($config['app']['debug']) {
        ini_set('display_errors', '1');
        error_reporting(E_ALL);
    } else {
        ini_set('display_errors', '0');
        error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    }

    Url::init($config['app']['url'], $config['app']['base_path']);

    $requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $currentPath = Url::currentPath();

    // Allow self-framing only on Jotform Thank You redirect endpoints for iframe breakout
    $jotformReturnRoutes = [
        '/upcoming-seva/complete'  => 'upcoming_event',
        '/pooja-services/complete' => 'pooja_services',
        '/annual-pooja/complete'   => 'annual_pooja',
    ];
    $isJotformReturn = isset($jotformReturnRoutes[$currentPath]);

    Security::sendSecurityHeaders($config['portal']['events_iframe_url'], $isJotformReturn);

    $pdo = Database::connect($config['db']);

    $upcomingSevaController = new UpcomingSevaController($pdo, $jotformConfig, $config['mail']);

    // 1. Public server-to-server Jotform webhook (?type=upcoming_event|pooja_services|annual_pooja)
    // Handled before SessionService so PHP never starts a session or emits Set-Cookie
    if ($requestMethod === 'POST' && $currentPath === '/webhooks/jotform-seva') {
        header_remove('Set-Cookie');
        $upcomingSevaController->webhook();
        exit;
    }

    // 2. Jotform Thank You Redirect callbacks (stateless — never overwrite browser session cookie)
    if (($requestMethod === 'POST' || $requestMethod === 'GET') && isset($jotformReturnRoutes[$currentPath])) {
        header_remove('Set-Cookie');
        $upcomingSevaController->complete(null, $config['app']['base_path'], $jotformReturnRoutes[$currentPath]);
        exit;
    }

    // Models
    $userModel = new User($pdo);
    $authProviderModel = new AuthProvider($pdo);
    $passwordResetModel = new PasswordResetToken($pdo);
    $rememberTokenModel = new RememberToken($pdo);
    $userSessionModel = new UserSession($pdo);
    $familyMemberModel = new FamilyMember($pdo);
    $sevaServiceModel = new SevaService($pdo);
    $sevaRequestModel = new SevaRequest($pdo);
    $auditLogModel = new AuditLog($pdo);

    // Middleware & Services
    $csrfMiddleware = new CsrfMiddleware();
    $rateLimitMiddleware = new RateLimitMiddleware($pdo);
    $sessionService = new SessionService($userModel, $userSessionModel, $rememberTokenModel, $config);
    $sessionService->startPhpSession();
    $authMiddleware = new AuthMiddleware($sessionService);

    $mailService = new MailService($config['mail'], $config['app']['name']);
    $authService = new AuthService($userModel, $sessionService, $rateLimitMiddleware, $auditLogModel);
    $passwordResetService = new PasswordResetService(
        $userModel,
        $passwordResetModel,
        $sessionService,
        $mailService,
        $rateLimitMiddleware,
        $auditLogModel,
        $config
    );
    $googleOAuthService = new GoogleOAuthService($config['google']);

    // Controllers
    $authController = new AuthController($config, $authService, $sessionService, $passwordResetService, $auditLogModel);
    $googleController = new GoogleAuthController(
        $config,
        $pdo,
        $googleOAuthService,
        $userModel,
        $authProviderModel,
        $sessionService,
        $auditLogModel
    );
    $dashboardController = new DashboardController($config, $sessionService, $templeConfig);
    $sevaController = new SevaController($config, $sessionService, $sevaServiceModel, $sevaRequestModel, $auditLogModel, $templeConfig);
    $familyController = new FamilyController($config, $sessionService, $familyMemberModel, $auditLogModel, $nakshatras);
    $profileController = new ProfileController($config, $sessionService, $userModel, $authProviderModel, $auditLogModel);
    $adminPoojaController = new AdminPoojaController($pdo, $config['mail']);

    // Helper matching BaseController::renderPortal()
    $renderPortalView = static function (array $data) use ($config): void {
        $flashes = [];
        foreach (['success', 'error', 'info'] as $type) {
            $key = '_flash_' . $type;
            if (!empty($_SESSION[$key])) {
                $flashes[$type] = (string) $_SESSION[$key];
                unset($_SESSION[$key]);
            }
        }

        View::render($data['view'], array_merge([
            'appName'          => $config['app']['name'],
            'templeWebsiteUrl' => $config['portal']['temple_website_url'],
            'flashes'          => $flashes,
        ], $data), 'portal');
    };

    // 3. Authenticated Jotform Seva pages (Upcoming Event, Pooja Services, Annual Pooja)
    $sevaFormRoutes = [
        '/upcoming-seva'  => 'upcoming_event',
        '/pooja-services' => 'pooja_services',
        '/annual-pooja'   => 'annual_pooja',
    ];
    if ($requestMethod === 'GET' && isset($sevaFormRoutes[$currentPath])) {
        $user = $sessionService->authenticateRequest();
        if ($user === null) {
            header('Location: ' . Url::to('/login'));
            exit;
        }
        $renderPortalView($upcomingSevaController->showForm($user, $sevaFormRoutes[$currentPath]));
        exit;
    }

    // 4. Authenticated unified My Sevas page (Daily Seva + Pooja Services + Annual Pooja + Upcoming Event)
    if ($requestMethod === 'GET' && $currentPath === '/my-sevas') {
        $user = $sessionService->authenticateRequest();
        if ($user === null) {
            header('Location: ' . Url::to('/login'));
            exit;
        }
        $renderPortalView($upcomingSevaController->mySevas($user));
        exit;
    }

// 5. Admin Pooja Services routes (requires role === 'admin')
    $adminPoojaRoutes = [
        '/admin/pooja-services',
        '/admin/pooja-services/confirm',
        '/admin/pooja-services/cancel',
        '/admin/pooja-services/update-date',
    ];
    if (in_array($currentPath, $adminPoojaRoutes, true)) {
        $user = $sessionService->authenticateRequest();
        if ($user === null) {
            header('Location: ' . Url::to('/login'));
            exit;
        }
        if (($user['role'] ?? 'devotee') !== 'admin') {
            http_response_code(403);
            View::render('errors/403', ['pageTitle' => 'Access Denied']);
            exit;
        }

        if ($requestMethod === 'GET' && $currentPath === '/admin/pooja-services') {
            $renderPortalView($adminPoojaController->index($user));
            exit;
        }

        if ($requestMethod === 'POST' && $currentPath === '/admin/pooja-services/confirm') {
            $csrfMiddleware->handle();
            $adminPoojaController->confirm($user);
            exit;
        }

        if ($requestMethod === 'POST' && $currentPath === '/admin/pooja-services/cancel') {
            $csrfMiddleware->handle();
            $adminPoojaController->cancel($user);
            exit;
        }

        if ($requestMethod === 'POST' && $currentPath === '/admin/pooja-services/update-date') {
            $csrfMiddleware->handle();
            $adminPoojaController->updateDate($user);
            exit;
        }

        // Redirect GET requests on POST-only action URLs back to the admin grid
        header('Location: ' . Url::to('/admin/pooja-services'));
        exit;
    }

    // Redirect retired /book-seva page to Pooja Services
    if ($currentPath === '/book-seva' || str_starts_with($currentPath, '/book-seva/')) {
        header('Location: ' . Url::to('/pooja-services'), true, 302);
        exit;
    }

    // Register & dispatch existing portal routes
    $router = new Router();
    $registerRoutes = require $rootPath . '/routes/web.php';
    $registerRoutes(
        $router,
        $sessionService,
        $authMiddleware,
        $csrfMiddleware,
        $authController,
        $googleController,
        $dashboardController,
        $sevaController,
        $familyController,
        $profileController
    );

    $router->dispatch($requestMethod, $currentPath);
} catch (\Throwable $e) {
    Security::logError('Unhandled application exception', $e);
    http_response_code(500);
    if (isset($config) && !empty($config['app']['debug'])) {
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        View::render('errors/500', ['pageTitle' => 'Temporary Error']);
    }
}