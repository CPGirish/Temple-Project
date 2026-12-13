<?php
declare(strict_types=1);
/** @var array $old */
/** @var ?string $error */
/** @var bool $googleEnabled */
/** @var string $templeWebsiteUrl */
/** @var string $csrfToken */
/** @var callable $e */
/** @var callable $url */
/** @var callable $asset */
?>
<div class="card">
    <img class="logo" src="<?= $e($asset('images/skv-logo.png')) ?>" alt="Shri Krishna Vrundavana Houston logo">
    <h1>Welcome back</h1>
    <p class="subtitle">Sign in to your SKV account.</p>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error" role="alert"><?= $e($error) ?></div>
    <?php endif; ?>
<!--
    <a class="btn google-btn full" href="<?= $e($url('/auth/google')) ?>" <?= !$googleEnabled ? 'aria-disabled="true"' : '' ?>>
        <svg class="google-svg" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
            <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.4h6.5c-.3 1.5-1.1 2.8-2.4 3.6v3h3.9c2.3-2.1 3.5-5.2 3.5-8.7z"/>
            <path fill="#34A853" d="M12 24c3.2 0 6-1.1 8-2.9l-3.9-3c-1.1.7-2.5 1.2-4.1 1.2-3.1 0-5.8-2.1-6.7-5H1.3v3.1C3.3 21.4 7.4 24 12 24z"/>
            <path fill="#FBBC05" d="M5.3 14.3c-.2-.7-.4-1.5-.4-2.3s.1-1.6.4-2.3V6.6H1.3C.5 8.2 0 10.1 0 12s.5 3.8 1.3 5.4l4-3.1z"/>
            <path fill="#EA4335" d="M12 4.8c1.8 0 3.4.6 4.6 1.8l3.5-3.5C18 1.1 15.2 0 12 0 7.4 0 3.3 2.6 1.3 6.6l4 3.1c.9-2.9 3.6-4.9 6.7-4.9z"/>
        </svg>
        <span>Continue with Google</span>
    </a>

    <div class="or">OR CONTINUE WITH EMAIL</div>-->

    <form method="post" action="<?= $e($url('/login')) ?>" novalidate>
        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">

        <div class="field">
            <label for="login-email">Email Address</label>
            <input id="login-email" name="email" type="email" autocomplete="email" value="<?= $e($old['email'] ?? '') ?>" required>
        </div>

        <div class="field">
            <label for="login-password">Password</label>
            <div class="password-wrap">
                <input id="login-password" name="password" type="password" autocomplete="current-password" required>
                <button type="button" class="toggle-pw" data-target="login-password" aria-label="Show password" aria-pressed="false">Show</button>
            </div>
        </div>

        <div class="form-row-between">
            <label class="checkbox-inline">
                <input type="checkbox" name="remember_me" value="1">
                <span>Remember Me</span>
            </label>
            <a href="<?= $e($url('/forgot-password')) ?>">Forgot password?</a>
        </div>

        <button type="submit" class="btn primary full">Sign In</button>
    </form>

    <p class="auth-switch">Don't have an account? <a href="<?= $e($url('/register')) ?>">Create an account</a></p>
</div>
