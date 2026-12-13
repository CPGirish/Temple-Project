<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Security;
use App\Helpers\Url;
use App\Models\RememberToken;
use App\Models\User;
use App\Models\UserSession;

final class SessionService
{
    public const REMEMBER_COOKIE = 'skv_remember';

    private ?array $currentUser = null;

    public function __construct(
        private readonly User $users,
        private readonly UserSession $sessions,
        private readonly RememberToken $rememberTokens,
        private readonly array $config
    ) {
    }

    public function startPhpSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isSecure = Security::isHttps();
        $cookiePath = Url::basePath() !== '' ? Url::basePath() . '/' : '/';

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', $isSecure ? '1' : '0');

        session_name('SKV_PORTAL_SESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $cookiePath,
            'domain' => '',
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax', // Compatible with Google OAuth redirects
        ]);

        session_start();
    }

    public function loginUser(int $userId, bool $rememberMe = false): void
    {
        $this->startPhpSession();
        session_regenerate_id(true);

        $_SESSION['auth_user_id'] = $userId;
        $_SESSION['auth_started_at'] = time();
        $_SESSION['_csrf_token'] = Security::randomToken(32);

        $timeout = (int) $this->config['portal']['session_timeout_minutes'];
        $sessionHash = Security::hashToken(session_id());
        $this->sessions->create($userId, $sessionHash, $timeout);
        $this->users->touchLastLogin($userId);

        if ($rememberMe) {
            $this->issueRememberCookie($userId);
        }

        $this->currentUser = $this->users->findById($userId);
    }

    public function authenticateRequest(): ?array
    {
        $this->startPhpSession();

        if ($this->currentUser !== null) {
            return $this->currentUser;
        }

        $userId = isset($_SESSION['auth_user_id']) ? (int) $_SESSION['auth_user_id'] : 0;
        if ($userId > 0) {
            $sessionHash = Security::hashToken(session_id());
            $activeSession = $this->sessions->findActive($userId, $sessionHash);
            if ($activeSession !== null) {
                $user = $this->users->findById($userId);
                if ($user !== null && $user['status'] === 'active') {
                    $timeout = (int) $this->config['portal']['session_timeout_minutes'];
                    $this->sessions->touch((int) $activeSession['id'], $timeout);
                    $this->currentUser = $user;
                    return $user;
                }
            }
            // Session was revoked or expired in DB
            $this->clearLocalSessionOnly();
        }

        // Fallback: try secure Remember Me split-token cookie
        return $this->authenticateViaRememberCookie();
    }

    public function currentUser(): ?array
    {
        return $this->authenticateRequest();
    }

    public function logoutCurrentSession(): void
    {
        $this->startPhpSession();

        if (session_id() !== '') {
            $this->sessions->revokeByHash(Security::hashToken(session_id()));
        }

        $this->revokeCurrentRememberCookie();
        $this->clearLocalSessionOnly();
        $this->currentUser = null;
    }

    public function revokeAllUserSessionsAndTokens(int $userId): void
    {
        $this->sessions->revokeAllForUser($userId);
        $this->rememberTokens->deleteAllForUser($userId);
    }

    private function issueRememberCookie(int $userId): void
    {
        $selector = bin2hex(random_bytes(12)); // 24 hex chars
        $validator = bin2hex(random_bytes(32)); // 64 hex chars
        $validatorHash = Security::hashToken($validator);
        $days = (int) $this->config['portal']['remember_me_days'];

        $this->rememberTokens->create($userId, $selector, $validatorHash, $days);
        $this->setRememberCookieHeader($selector . ':' . $validator, time() + ($days * 86400));
    }

    private function authenticateViaRememberCookie(): ?array
    {
        $raw = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if (!is_string($raw) || !str_contains($raw, ':')) {
            return null;
        }

        [$selector, $validator] = explode(':', $raw, 2);
        if (!preg_match('/^[a-f0-9]{24}$/', $selector) || !preg_match('/^[a-f0-9]{64}$/', $validator)) {
            $this->clearRememberCookieHeader();
            return null;
        }

        $record = $this->rememberTokens->findValidBySelector($selector);
        if ($record === null) {
            $this->clearRememberCookieHeader();
            return null;
        }

        $providedHash = Security::hashToken($validator);
        if (!hash_equals($record['validator_hash'], $providedHash)) {
            // Possible token theft: revoke the selector immediately
            $this->rememberTokens->deleteBySelector($selector);
            $this->clearRememberCookieHeader();
            return null;
        }

        $user = $this->users->findById((int) $record['user_id']);
        if ($user === null || $user['status'] !== 'active') {
            $this->rememberTokens->deleteBySelector($selector);
            $this->clearRememberCookieHeader();
            return null;
        }

        // Rotate validator on every automatic login
        $newValidator = bin2hex(random_bytes(32));
        $days = (int) $this->config['portal']['remember_me_days'];
        $this->rememberTokens->rotate((int) $record['id'], Security::hashToken($newValidator), $days);
        $this->setRememberCookieHeader($selector . ':' . $newValidator, time() + ($days * 86400));

        // Establish fresh authenticated PHP + DB session
        session_regenerate_id(true);
        $_SESSION['auth_user_id'] = (int) $user['id'];
        $_SESSION['auth_started_at'] = time();
        $_SESSION['_csrf_token'] = Security::randomToken(32);

        $timeout = (int) $this->config['portal']['session_timeout_minutes'];
        $this->sessions->create((int) $user['id'], Security::hashToken(session_id()), $timeout);
        $this->users->touchLastLogin((int) $user['id']);

        $this->currentUser = $user;
        return $user;
    }

    private function revokeCurrentRememberCookie(): void
    {
        $raw = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if (is_string($raw) && str_contains($raw, ':')) {
            [$selector] = explode(':', $raw, 2);
            if (preg_match('/^[a-f0-9]{24}$/', $selector)) {
                $this->rememberTokens->deleteBySelector($selector);
            }
        }
        $this->clearRememberCookieHeader();
    }

    private function setRememberCookieHeader(string $value, int $expires): void
    {
        if (headers_sent()) {
            return;
        }
        $cookiePath = Url::basePath() !== '' ? Url::basePath() . '/' : '/';
        setcookie(self::REMEMBER_COOKIE, $value, [
            'expires' => $expires,
            'path' => $cookiePath,
            'domain' => '',
            'secure' => Security::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function clearRememberCookieHeader(): void
    {
        $this->setRememberCookieHeader('', time() - 3600);
        unset($_COOKIE[self::REMEMBER_COOKIE]);
    }

    private function clearLocalSessionOnly(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
