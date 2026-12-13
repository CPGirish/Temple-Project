<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Security;
use App\Helpers\Validator;
use App\Middleware\RateLimitMiddleware;
use App\Models\AuditLog;
use App\Models\User;
use PDOException;

final class AuthService
{
    public function __construct(
        private readonly User $users,
        private readonly SessionService $sessions,
        private readonly RateLimitMiddleware $rateLimiter,
        private readonly AuditLog $audit
    ) {
    }

    /**
     * @return array{ok: bool, errors: array<string, string>, user_id?: int}
     */
    public function registerManual(array $input): array
    {
        $validated = Validator::validateRegistration($input, true);
        if ($validated['errors'] !== []) {
            return ['ok' => false, 'errors' => $validated['errors']];
        }

        $data = $validated['data'];
        if ($this->users->findByEmail($data['email']) !== null) {
            return [
                'ok' => false,
                'errors' => ['email' => 'An account with this email address already exists. Please sign in instead.'],
            ];
        }

        try {
            $userId = $this->users->create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'street_address' => $data['street_address'],
                'city' => $data['city'],
                'state' => $data['state'],
                'zip_code' => $data['zip_code'],
                'password_hash' => Security::hashPassword($data['password']),
                'email_verified_at' => null, // Unverified until ownership established
                'terms_accepted_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return [
                    'ok' => false,
                    'errors' => ['email' => 'An account with this email address already exists. Please sign in instead.'],
                ];
            }
            throw $e;
        }

        $this->audit->record($userId, 'user_registered_manual', 'user', $userId);
        $this->sessions->loginUser($userId, false);

        return ['ok' => true, 'errors' => [], 'user_id' => $userId];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function loginManual(string $emailInput, string $password, bool $rememberMe): array
    {
        $email = Validator::normalizeEmail($emailInput);
        if (!Validator::isValidEmail($email) || $password === '') {
            return ['ok' => false, 'error' => 'Invalid email address or password.'];
        }

        if ($this->rateLimiter->isRateLimited('login', $email, 5, 15)) {
            return ['ok' => false, 'error' => 'Too many sign-in attempts. Please wait 15 minutes and try again.'];
        }

        $user = $this->users->findByEmail($email);

        // Mitigate timing differences when user does not exist or has no local password
        $dummyHash = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        $hashToCheck = ($user !== null && !empty($user['password_hash'])) ? $user['password_hash'] : $dummyHash;
        $passwordMatches = Security::verifyPassword($password, $hashToCheck);

        if ($user === null || $user['status'] !== 'active' || empty($user['password_hash']) || !$passwordMatches) {
            $this->rateLimiter->recordAttempt('login', $email, false);
            return ['ok' => false, 'error' => 'Invalid email address or password.'];
        }

        $this->rateLimiter->recordAttempt('login', $email, true);
        $this->rateLimiter->clearFailures('login', $email);

        $this->sessions->loginUser((int) $user['id'], $rememberMe);
        $this->audit->record((int) $user['id'], 'user_logged_in', 'user', (int) $user['id']);

        return ['ok' => true];
    }
}
