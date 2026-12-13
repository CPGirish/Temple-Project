<?php
declare(strict_types=1);
/** @var string $token */
/** @var bool $tokenValid */
/** @var ?string $error */
/** @var string $csrfToken */
/** @var callable $e */
/** @var callable $url */
/** @var callable $asset */
?>
<div class="card">
    <img class="logo" src="<?= $e($asset('images/skv-logo.png')) ?>" alt="Shri Krishna Vrundavana Houston logo">
    <h1>Reset password</h1>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error" role="alert"><?= $e($error) ?></div>
    <?php endif; ?>

    <?php if ($tokenValid): ?>
        <p class="subtitle">Choose a strong new password of at least 12 characters.</p>
        <form method="post" action="<?= $e($url('/reset-password')) ?>" data-validate-reset="true" novalidate>
            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="token" value="<?= $e($token) ?>">

            <div class="field">
                <label for="reset-password">New Password <span class="req" aria-hidden="true">*</span></label>
                <div class="password-wrap">
                    <input id="reset-password" name="password" type="password" autocomplete="new-password" minlength="12" required>
                    <button type="button" class="toggle-pw" data-target="reset-password" aria-label="Show password" aria-pressed="false">Show</button>
                </div>
                <small class="field-hint">Must be at least 12 characters.</small>
            </div>

            <div class="field">
                <label for="reset-confirm-password">Confirm New Password <span class="req" aria-hidden="true">*</span></label>
                <div class="password-wrap">
                    <input id="reset-confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="12" required>
                    <button type="button" class="toggle-pw" data-target="reset-confirm-password" aria-label="Show password" aria-pressed="false">Show</button>
                </div>
            </div>

            <button type="submit" class="btn primary full">Reset Password</button>
        </form>
    <?php else: ?>
        <p class="auth-switch"><a class="btn primary full" href="<?= $e($url('/forgot-password')) ?>">Request a New Reset Link</a></p>
    <?php endif; ?>

    <p class="auth-switch"><a href="<?= $e($url('/login')) ?>">Back to Sign In</a></p>
</div>
