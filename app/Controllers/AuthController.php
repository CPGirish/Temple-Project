<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Services\AuthService;
use App\Services\PasswordResetService;
use App\Services\SessionService;
use App\Services\PortalEmailService;

final class AuthController extends BaseController
{
    public function __construct(
        array $config,
        private readonly AuthService $authService,
        private readonly SessionService $sessionService,
        private readonly PasswordResetService $resetService,
        private readonly AuditLog $audit
    ) {
        parent::__construct($config);
    }

    public function showLogin(): void
    {
        if ($this->sessionService->authenticateRequest() !== null) {
            $this->redirect('/dashboard');
            return;
        }

        $this->renderAuth('auth/login', [
            'pageTitle' => 'Sign In',
            'old' => ['email' => ''],
            'error' => null,
        ]);
    }

    public function handleLogin(): void
    {
        $email = (string) ($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $rememberMe = !empty($_POST['remember_me']);

        $result = $this->authService->loginManual($email, $password, $rememberMe);
        if ($result['ok']) {
            $this->redirect('/dashboard');
            return;
        }

        $this->renderAuth('auth/login', [
            'pageTitle' => 'Sign In',
            'old' => ['email' => trim($email)],
            'error' => $result['error'] ?? 'Invalid email address or password.',
        ]);
    }

    public function showRegister(): void
    {
        if ($this->sessionService->authenticateRequest() !== null) {
            $this->redirect('/dashboard');
            return;
        }

        $this->renderAuth('auth/register', [
            'pageTitle' => 'Create Your Account',
            'old' => [],
            'errors' => [],
        ]);
    }

    public function handleRegister(): void
    {
        $result = $this->authService->registerManual($_POST);
        if ($result['ok']) {
            $registeredUser = (isset($result['user']) && is_array($result['user']))
                ? $result['user']
                : ($this->sessionService->authenticateRequest() ?? [
                    'first_name'     => trim((string) ($_POST['first_name'] ?? '')),
                    'last_name'      => trim((string) ($_POST['last_name'] ?? '')),
                    'email'          => trim((string) ($_POST['email'] ?? '')),
                    'phone'          => trim((string) ($_POST['phone'] ?? $_POST['phone_number'] ?? '')),
                    'street_address' => trim((string) ($_POST['street_address'] ?? $_POST['address'] ?? '')),
                    'city'           => trim((string) ($_POST['city'] ?? '')),
                    'state'          => trim((string) ($_POST['state'] ?? '')),
                    'zip_code'       => trim((string) ($_POST['zip_code'] ?? $_POST['zip'] ?? '')),
                ]);

            $portalMailer = new PortalEmailService(array_merge($this->config['mail'] ?? [], [
                'portal_url'         => $this->config['app']['url'] ?? '',
                'temple_website_url' => $this->config['portal']['temple_website_url'] ?? '',
            ]));
            $portalMailer->sendRegistrationConfirmation($registeredUser);

            $this->flash('success', 'Welcome to the SKV Houston Devotee Portal! Your account has been created.');
            $this->redirect('/dashboard');
            return;
        }

        $old = $_POST;
        unset($old['password'], $old['confirm_password'], $old['_csrf_token']);

        $this->renderAuth('auth/register', [
            'pageTitle' => 'Create Your Account',
            'old' => $old,
            'errors' => $result['errors'],
        ]);
    }

    public function showForgotPassword(): void
    {
        if ($this->sessionService->authenticateRequest() !== null) {
            $this->redirect('/dashboard');
            return;
        }

        $this->renderAuth('auth/forgot-password', [
            'pageTitle' => 'Forgot Password',
            'old' => ['email' => ''],
            'error' => null,
            'confirmation' => null,
        ]);
    }

    public function handleForgotPassword(): void
    {
        $email = (string) ($_POST['email'] ?? '');
        $result = $this->resetService->requestReset($email);

        if (!$result['ok']) {
            $this->renderAuth('auth/forgot-password', [
                'pageTitle' => 'Forgot Password',
                'old' => ['email' => trim($email)],
                'error' => $result['error'] ?? 'Unable to process request.',
                'confirmation' => null,
            ]);
            return;
        }

        $this->renderAuth('auth/forgot-password', [
            'pageTitle' => 'Forgot Password',
            'old' => ['email' => ''],
            'error' => null,
            'confirmation' => $result['message'],
        ]);
    }

    public function showResetPassword(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        $validToken = $this->resetService->validateRawToken($token);

        $this->renderAuth('auth/reset-password', [
            'pageTitle' => 'Reset Password',
            'token' => $validToken !== null ? $token : '',
            'tokenValid' => $validToken !== null,
            'error' => $validToken === null
                ? 'This password reset link is invalid or has expired. Please request a new reset link.'
                : null,
        ]);
    }

    public function handleResetPassword(): void
    {
        $token = (string) ($_POST['token'] ?? '');
        $newPassword = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        $result = $this->resetService->completeReset($token, $newPassword, $confirmPassword);
        if ($result['ok']) {
            $this->flash('success', 'Your password has been reset successfully. Please sign in with your new password.');
            $this->redirect('/login');
            return;
        }

        $tokenStillValid = $this->resetService->validateRawToken($token) !== null;
        $this->renderAuth('auth/reset-password', [
            'pageTitle' => 'Reset Password',
            'token' => $tokenStillValid ? $token : '',
            'tokenValid' => $tokenStillValid,
            'error' => $result['error'] ?? 'Could not reset password.',
        ]);
    }

    public function handleLogout(): void
    {
        $user = $this->sessionService->currentUser();
        $userId = $user !== null ? (int) $user['id'] : null;

        $this->sessionService->logoutCurrentSession();
        if ($userId !== null) {
            $this->audit->record($userId, 'user_logged_out', 'user', $userId);
        }

        $this->sessionService->startPhpSession();
        $this->flash('info', 'You have been signed out securely.');
        $this->redirect('/login');
    }
}
