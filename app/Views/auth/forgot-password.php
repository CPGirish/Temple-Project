<?php
declare(strict_types=1);
/** @var array $old */
/** @var ?string $error */
/** @var ?string $confirmation */
/** @var string $csrfToken */
/** @var callable $e */
/** @var callable $url */
/** @var callable $asset */
?>
<div class="card">
    <img class="logo" src="<?= $e($asset('images/skv-logo.png')) ?>" alt="Shri Krishna Vrundavana Houston logo">
    <h1>Forgot password?</h1>
    <p class="subtitle">Enter your email address to receive a secure password reset link.</p>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error" role="alert"><?= $e($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($confirmation)): ?>
        <div class="alert alert-success" role="status"><?= $e($confirmation) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= $e($url('/forgot-password')) ?>" novalidate>
        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">

        <div class="field">
            <label for="forgot-email">Email Address</label>
            <input id="forgot-email" name="email" type="email" autocomplete="email" value="<?= $e($old['email'] ?? '') ?>" required>
        </div>

        <button type="submit" class="btn primary full">Send Reset Link</button>
    </form>

    <p class="auth-switch"><a href="<?= $e($url('/login')) ?>">Back to Sign In</a></p>
</div>
