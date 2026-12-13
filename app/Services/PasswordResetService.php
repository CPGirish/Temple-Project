<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Security;
use App\Helpers\Url;
use App\Helpers\Validator;
use App\Middleware\RateLimitMiddleware;
use App\Models\AuditLog;
use App\Models\PasswordResetToken;
use App\Models\User;

final class PasswordResetService
{
    public const GENERIC_CONFIRMATION = 'If an account exists for the email address provided, you will receive a password reset link shortly.';

    public function __construct(
        private readonly User $users,
        private readonly PasswordResetToken $tokens,
        private readonly SessionService $sessions,
        private readonly MailService $mailer,
        private readonly RateLimitMiddleware $rateLimiter,
        private readonly AuditLog $audit,
        private readonly array $config
    ) {
    }

    /**
     * Always returns the same user-facing message to prevent account enumeration.
     */
    public function requestReset(string $emailInput): array
    {
        $email = Validator::normalizeEmail($emailInput);
        if (!Validator::isValidEmail($email)) {
            return ['ok' => false, 'error' => 'Please enter a valid email address.'];
        }

        if ($this->rateLimiter->isRateLimited('password_reset', $email, 5, 30)) {
            return ['ok' => false, 'error' => 'Too many password reset requests. Please try again later.'];
        }

        // Count request for rate limiting regardless of whether account exists
        $this->rateLimiter->recordAttempt('password_reset', $email, false);

        $user = $this->users->findByEmail($email);
        if ($user !== null && $user['status'] === 'active') {
            $rawToken = Security::randomToken(32);
            $tokenHash = Security::hashToken($rawToken);
            $expiryMinutes = (int) $this->config['portal']['password_reset_expiry_minutes'];

            $this->tokens->create((int) $user['id'], $tokenHash, $expiryMinutes);
            $resetUrl = Url::full('/reset-password') . '?token=' . urlencode($rawToken);

            $isGoogleOnly = empty($user['password_hash']);
            $this->mailer->sendPasswordResetEmail(
                $user['email'],
                $user['first_name'],
                $resetUrl,
                $expiryMinutes,
                $isGoogleOnly
            );
            $this->audit->record((int) $user['id'], 'password_reset_requested', 'user', (int) $user['id']);
        }

        return ['ok' => true, 'message' => self::GENERIC_CONFIRMATION];
    }

    public function validateRawToken(?string $rawToken): ?array
    {
        if (!is_string($rawToken) || !preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
            return null;
        }
        return $this->tokens->findValidByHash(Security::hashToken($rawToken));
    }

    public function completeReset(?string $rawToken, string $newPassword, string $confirmPassword): array
    {
        $tokenRow = $this->validateRawToken($rawToken);
        if ($tokenRow === null) {
            return ['ok' => false, 'error' => 'This password reset link is invalid or has expired. Please request a new link.'];
        }

        if (!Validator::isValidPassword($newPassword)) {
            return ['ok' => false, 'error' => 'New password must be at least ' . Validator::MIN_PASSWORD_LENGTH . ' characters long.'];
        }

        if ($newPassword !== $confirmPassword) {
            return ['ok' => false, 'error' => 'Confirm New Password must match New Password.'];
        }

        $userId = (int) $tokenRow['user_id'];
        $this->users->updatePassword($userId, Security::hashPassword($newPassword));
        $this->tokens->markUsedAndInvalidateOthers((int) $tokenRow['id'], $userId);
        $this->sessions->revokeAllUserSessionsAndTokens($userId);
        $this->audit->record($userId, 'password_reset_completed', 'user', $userId);

        return ['ok' => true];
    }
}
