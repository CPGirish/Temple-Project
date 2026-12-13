<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Helpers\Validator;
use App\Models\AuditLog;
use App\Models\AuthProvider;
use App\Models\User;
use App\Services\SessionService;

final class ProfileController extends BaseController
{
    public function __construct(
        array $config,
        private readonly SessionService $sessionService,
        private readonly User $users,
        private readonly AuthProvider $authProviders,
        private readonly AuditLog $audit
    ) {
        parent::__construct($config);
    }

    public function index(): void
    {
        $user = $this->sessionService->currentUser();
        if ($user === null) {
            $this->redirect('/login');
            return;
        }

        $providers = $this->authProviders->findByUserId((int) $user['id']);
        $hasLocalPassword = !empty($user['password_hash']);
        $hasGoogleLinked = false;
        foreach ($providers as $provider) {
            if ($provider['provider'] === 'google') {
                $hasGoogleLinked = true;
            }
        }

        $errors = $_SESSION['_profile_errors'] ?? [];
        $passwordErrors = $_SESSION['_password_errors'] ?? [];
        $old = $_SESSION['_profile_old'] ?? [];
        unset($_SESSION['_profile_errors'], $_SESSION['_password_errors'], $_SESSION['_profile_old']);

        $this->renderPortal('profile/index', $user, 'profile', [
            'pageTitle' => 'My Profile',
            'breadcrumb' => 'Account',
            'hasLocalPassword' => $hasLocalPassword,
            'hasGoogleLinked' => $hasGoogleLinked,
            'formattedPhone' => Validator::formatUsPhone($user['phone'] ?? ''),
            'errors' => $errors,
            'passwordErrors' => $passwordErrors,
            'old' => $old,
        ]);
    }

    public function update(): void
    {
        $user = $this->sessionService->currentUser();
        if ($user === null) {
            $this->redirect('/login');
            return;
        }

        $validated = Validator::validateProfileUpdate($_POST);
        if ($validated['errors'] !== []) {
            $old = $_POST;
            unset($old['_csrf_token']);
            $_SESSION['_profile_old'] = $old;
            $_SESSION['_profile_errors'] = $validated['errors'];
            $this->redirect('/profile');
            return;
        }

        $this->users->updateProfile((int) $user['id'], $validated['data']);
        $this->audit->record((int) $user['id'], 'profile_updated', 'user', (int) $user['id']);

        $this->flash('success', 'Your profile details have been updated.');
        $this->redirect('/profile');
    }

    public function changePassword(): void
    {
        $user = $this->sessionService->currentUser();
        if ($user === null) {
            $this->redirect('/login');
            return;
        }

        $hasLocalPassword = !empty($user['password_hash']);
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        $errors = [];
        if ($hasLocalPassword) {
            if (!Security::verifyPassword($currentPassword, $user['password_hash'])) {
                $errors['current_password'] = 'Current password is incorrect.';
            }
        } else {
            // Google-only user cannot bypass change-password if not supported; here we safely allow setting a local password while authenticated
            // or require valid new password
        }

        if (!Validator::isValidPassword($newPassword)) {
            $errors['new_password'] = 'New password must be at least ' . Validator::MIN_PASSWORD_LENGTH . ' characters long.';
        }

        if ($newPassword !== $confirmPassword) {
            $errors['confirm_password'] = 'Confirm New Password must match New Password.';
        }

        if ($errors !== []) {
            $_SESSION['_password_errors'] = $errors;
            $this->redirect('/profile');
            return;
        }

        $this->users->updatePassword((int) $user['id'], Security::hashPassword($newPassword));
        $this->sessionService->revokeAllUserSessionsAndTokens((int) $user['id']);
        // Keep current session active after fresh re-issue
        $this->sessionService->loginUser((int) $user['id'], false);
        $this->audit->record((int) $user['id'], 'password_changed', 'user', (int) $user['id']);

        $this->flash('success', $hasLocalPassword
            ? 'Your password has been updated and other sessions have been signed out.'
            : 'A local portal password has been set for your account.');
        $this->redirect('/profile');
    }
}
