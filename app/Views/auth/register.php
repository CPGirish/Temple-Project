<?php
declare(strict_types=1);
/** @var array $old */
/** @var array $errors */
/** @var bool $googleEnabled */
/** @var string $templeWebsiteUrl */
/** @var string $csrfToken */
/** @var callable $e */
/** @var callable $url */
/** @var callable $asset */
?>
<div class="card card-wide">
    <img class="logo" src="<?= $e($asset('images/skv-logo.png')) ?>" alt="Shri Krishna Vrundavana Houston logo">
    <h1>Create your account</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" role="alert">Please correct the highlighted fields below.</div>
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

    <div class="or">OR CONTINUE WITH EMAIL</div> -->
    <p class="required-note"><span class="req">*</span> Required fields</p>

    <form method="post" action="<?= $e($url('/register')) ?>" data-validate-registration="true" novalidate>
        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">

        <div class="field">
            <label for="reg-first-name">First Name <span class="req" aria-hidden="true">*</span></label>
            <input id="reg-first-name" name="first_name" type="text" autocomplete="given-name" maxlength="80" value="<?= $e($old['first_name'] ?? '') ?>" required>
            <?php if (!empty($errors['first_name'])): ?><div class="field-error"><?= $e($errors['first_name']) ?></div><?php endif; ?>
        </div>

        <div class="field">
            <label for="reg-last-name">Last Name <span class="req" aria-hidden="true">*</span></label>
            <input id="reg-last-name" name="last_name" type="text" autocomplete="family-name" maxlength="80" value="<?= $e($old['last_name'] ?? '') ?>" required>
            <?php if (!empty($errors['last_name'])): ?><div class="field-error"><?= $e($errors['last_name']) ?></div><?php endif; ?>
        </div>

        <div class="field">
            <label for="reg-email">Email Address <span class="req" aria-hidden="true">*</span></label>
            <input id="reg-email" name="email" type="email" autocomplete="email" maxlength="254" value="<?= $e($old['email'] ?? '') ?>" required>
            <?php if (!empty($errors['email'])): ?><div class="field-error"><?= $e($errors['email']) ?></div><?php endif; ?>
        </div>

        <div class="field">
            <label for="reg-phone">Phone Number <span class="req" aria-hidden="true">*</span></label>
            <input id="reg-phone" name="phone" type="tel" autocomplete="tel" placeholder="(832) 555-0199" value="<?= $e($old['phone'] ?? '') ?>" required>
            <?php if (!empty($errors['phone'])): ?><div class="field-error"><?= $e($errors['phone']) ?></div><?php endif; ?>
        </div>

        <div class="address-fields">
            <div class="field">
                <label for="reg-street">Street Address <small>(optional)</small></label>
                <input id="reg-street" name="street_address" type="text" autocomplete="street-address" maxlength="180" placeholder="Start typing your address..." value="<?= $e($old['street_address'] ?? '') ?>">
            </div>

            <div class="address-row">
                <div class="field">
                    <label for="reg-city">City</label>
                    <input id="reg-city" name="city" type="text" autocomplete="address-level2" maxlength="80" placeholder="City" value="<?= $e($old['city'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="reg-state">State</label>
                    <input id="reg-state" name="state" type="text" autocomplete="address-level1" maxlength="60" placeholder="State" value="<?= $e($old['state'] ?? '') ?>">
                </div>
            </div>

            <div class="field">
                <label for="reg-zip">ZIP Code</label>
                <input id="reg-zip" name="zip_code" type="text" autocomplete="postal-code" inputmode="numeric" maxlength="10" placeholder="ZIP Code" value="<?= $e($old['zip_code'] ?? '') ?>">
                <?php if (!empty($errors['zip_code'])): ?><div class="field-error"><?= $e($errors['zip_code']) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="field">
            <label for="reg-password">Password <span class="req" aria-hidden="true">*</span></label>
            <div class="password-wrap">
                <input id="reg-password" name="password" type="password" autocomplete="new-password" minlength="12" required>
                <button type="button" class="toggle-pw" data-target="reg-password" aria-label="Show password" aria-pressed="false">Show</button>
            </div>
            <small class="field-hint">Must be at least 12 characters.</small>
            <?php if (!empty($errors['password'])): ?><div class="field-error"><?= $e($errors['password']) ?></div><?php endif; ?>
        </div>

        <div class="field">
            <label for="reg-confirm-password">Confirm Password <span class="req" aria-hidden="true">*</span></label>
            <div class="password-wrap">
                <input id="reg-confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="12" required>
                <button type="button" class="toggle-pw" data-target="reg-confirm-password" aria-label="Show password" aria-pressed="false">Show</button>
            </div>
            <?php if (!empty($errors['confirm_password'])): ?><div class="field-error"><?= $e($errors['confirm_password']) ?></div><?php endif; ?>
        </div>

        <div class="field">
            <label class="checkbox-inline">
                <input type="checkbox" name="terms_accepted" value="1" <?= !empty($old['terms_accepted']) ? 'checked' : '' ?> required>
                <span>I agree to the Terms and Privacy Policy <span class="req" aria-hidden="true">*</span></span>
            </label>
            <?php if (!empty($errors['terms_accepted'])): ?><div class="field-error"><?= $e($errors['terms_accepted']) ?></div><?php endif; ?>
        </div>

        <button type="submit" class="btn primary full">Create Account</button>
    </form>

    <p class="auth-switch">Already registered? <a href="<?= $e($url('/login')) ?>">Sign In</a></p>
    
</div>
