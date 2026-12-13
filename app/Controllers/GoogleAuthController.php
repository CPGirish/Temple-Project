<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Security;
use App\Helpers\Validator;
use App\Models\AuditLog;
use App\Models\AuthProvider;
use App\Models\User;
use App\Services\GoogleOAuthService;
use App\Services\SessionService;
use PDO;

final class GoogleAuthController extends BaseController
{
    public function __construct(
        array $config,
        private readonly PDO $pdo,
        private readonly GoogleOAuthService $googleOAuth,
        private readonly User $users,
        private readonly AuthProvider $authProviders,
        private readonly SessionService $sessionService,
        private readonly AuditLog $audit
    ) {
        parent::__construct($config);
    }

    public function start(): void
    {
        if (!$this->googleOAuth->isConfigured()) {
            $this->flash('error', 'Google Sign-In is not configured yet. Please sign in with your email and password.');
            $this->redirect('/login');
            return;
        }

        $authUrl = $this->googleOAuth->buildAuthorizationUrl();
        header('Location: ' . $authUrl);
    }

    public function callback(): void
    {
        if (!empty($_GET['error'])) {
            $this->flash('info', 'Google Sign-In was cancelled.');
            $this->redirect('/login');
            return;
        }

        $code = (string) ($_GET['code'] ?? '');
        $state = (string) ($_GET['state'] ?? '');

        if ($code === '' || $state === '') {
            $this->flash('error', 'Invalid Google authentication response.');
            $this->redirect('/login');
            return;
        }

        try {
            $claims = $this->googleOAuth->handleCallback($code, $state);
        } catch (\Throwable $e) {
            Security::logError('Google OAuth callback error', $e);
            $this->flash('error', 'Google authentication could not be verified. Please try again.');
            $this->redirect('/login');
            return;
        }

        // 1. Check if Google identity (provider + subject) is already linked
        $existingLink = $this->authProviders->findByProviderSubject('google', $claims['sub']);
        if ($existingLink !== null) {
            $user = $this->users->findById((int) $existingLink['user_id']);
            if ($user === null || $user['status'] !== 'active') {
                $this->flash('error', 'Your account is not active. Please contact the temple office.');
                $this->redirect('/login');
                return;
            }
            $this->sessionService->loginUser((int) $user['id'], false);
            $this->audit->record((int) $user['id'], 'user_logged_in_google', 'user', (int) $user['id']);
            $this->redirect('/dashboard');
            return;
        }

        // 2. Check if a manual account already exists with this email — DO NOT auto-merge!
        $existingEmailUser = $this->users->findByEmail($claims['email']);
        if ($existingEmailUser !== null) {
            $_SESSION['pending_google_link'] = [
                'user_id' => (int) $existingEmailUser['id'],
                'sub' => $claims['sub'],
                'email' => $claims['email'],
                'created_at' => time(),
            ];
            unset($_SESSION['pending_google_registration']);
            $this->redirect('/complete-profile');
            return;
        }

        // 3. New Google user: collect mandatory Phone Number, any missing name fields, optional address, and Terms
        $_SESSION['pending_google_registration'] = [
            'sub' => $claims['sub'],
            'email' => $claims['email'],
            'first_name' => $claims['given_name'],
            'last_name' => $claims['family_name'],
            'created_at' => time(),
        ];
        unset($_SESSION['pending_google_link']);
        $this->redirect('/complete-profile');
    }

    public function showCompleteProfile(): void
    {
        if (!empty($_SESSION['pending_google_link'])) {
            $pending = $_SESSION['pending_google_link'];
            if ((time() - (int) $pending['created_at']) > 900) {
                unset($_SESSION['pending_google_link']);
                $this->flash('error', 'Your Google verification session expired. Please try again.');
                $this->redirect('/login');
                return;
            }

            $this->renderAuth('auth/complete-profile', [
                'pageTitle' => 'Verify Account Ownership',
                'mode' => 'link',
                'pending' => $pending,
                'old' => [],
                'errors' => [],
            ]);
            return;
        }

        if (empty($_SESSION['pending_google_registration'])) {
            $this->redirect('/login');
            return;
        }

        $pending = $_SESSION['pending_google_registration'];
        if ((time() - (int) $pending['created_at']) > 900) {
            unset($_SESSION['pending_google_registration']);
            $this->flash('error', 'Your Google registration session expired. Please try again.');
            $this->redirect('/login');
            return;
        }

        $this->renderAuth('auth/complete-profile', [
            'pageTitle' => 'Complete Your Profile',
            'mode' => 'register',
            'pending' => $pending,
            'old' => [
                'first_name' => $pending['first_name'] ?? '',
                'last_name' => $pending['last_name'] ?? '',
            ],
            'errors' => [],
        ]);
    }

    public function handleCompleteProfile(): void
    {
        // Branch A: Proof-of-ownership verification before linking existing manual account
        if (!empty($_SESSION['pending_google_link'])) {
            $pending = $_SESSION['pending_google_link'];
            if ((time() - (int) $pending['created_at']) > 900) {
                unset($_SESSION['pending_google_link']);
                $this->flash('error', 'Verification session expired. Please try again.');
                $this->redirect('/login');
                return;
            }

            $existingPassword = (string) ($_POST['existing_password'] ?? '');
            $user = $this->users->findById((int) $pending['user_id']);

            if ($user === null || $user['status'] !== 'active' || !Security::verifyPassword($existingPassword, $user['password_hash'])) {
                $this->renderAuth('auth/complete-profile', [
                    'pageTitle' => 'Verify Account Ownership',
                    'mode' => 'link',
                    'pending' => $pending,
                    'old' => [],
                    'errors' => ['existing_password' => 'Incorrect password. Please verify your existing account password to link Google Sign-In.'],
                ]);
                return;
            }

            $this->authProviders->linkProvider((int) $user['id'], 'google', (string) $pending['sub']);
            $this->users->markEmailVerified((int) $user['id']);
            unset($_SESSION['pending_google_link']);

            $this->sessionService->loginUser((int) $user['id'], false);
            $this->audit->record((int) $user['id'], 'google_account_linked', 'user', (int) $user['id']);
            $this->flash('success', 'Your Google account has been securely linked.');
            $this->redirect('/dashboard');
            return;
        }

        // Branch B: New Google registration completion
        if (empty($_SESSION['pending_google_registration'])) {
            $this->redirect('/login');
            return;
        }

        $pending = $_SESSION['pending_google_registration'];
        if ((time() - (int) $pending['created_at']) > 900) {
            unset($_SESSION['pending_google_registration']);
            $this->flash('error', 'Registration session expired. Please try again.');
            $this->redirect('/login');
            return;
        }

        $input = $_POST;
        // Trust only verified Google email from server session, never from browser POST
        $input['email'] = $pending['email'];

        $validated = Validator::validateRegistration($input, false);
        if ($validated['errors'] !== []) {
            $old = $_POST;
            unset($old['_csrf_token']);
            $this->renderAuth('auth/complete-profile', [
                'pageTitle' => 'Complete Your Profile',
                'mode' => 'register',
                'pending' => $pending,
                'old' => $old,
                'errors' => $validated['errors'],
            ]);
            return;
        }

        $data = $validated['data'];

        // Re-check uniqueness inside transaction
        $this->pdo->beginTransaction();
        try {
            if ($this->authProviders->findByProviderSubject('google', (string) $pending['sub']) !== null) {
                $this->pdo->rollBack();
                unset($_SESSION['pending_google_registration']);
                $this->flash('info', 'This Google account is already registered. Please sign in.');
                $this->redirect('/login');
                return;
            }

            if ($this->users->findByEmail($data['email']) !== null) {
                $this->pdo->rollBack();
                unset($_SESSION['pending_google_registration']);
                $this->flash('error', 'An account with this email already exists. Please sign in first.');
                $this->redirect('/login');
                return;
            }

            $now = gmdate('Y-m-d H:i:s');
            $userId = $this->users->create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'street_address' => $data['street_address'],
                'city' => $data['city'],
                'state' => $data['state'],
                'zip_code' => $data['zip_code'],
                'password_hash' => null, // Google-only user does not require local password
                'email_verified_at' => $now,
                'terms_accepted_at' => $now,
            ]);

            $this->authProviders->linkProvider($userId, 'google', (string) $pending['sub']);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Security::logError('Google registration completion failed', $e);
            $this->flash('error', 'Could not complete registration. Please try again.');
            $this->redirect('/login');
            return;
        }

        unset($_SESSION['pending_google_registration']);
        $this->sessionService->loginUser($userId, false);
        $this->audit->record($userId, 'user_registered_google', 'user', $userId);
        $this->flash('success', 'Welcome to the SKV Houston Devotee Portal!');
        $this->redirect('/dashboard');
    }
}
