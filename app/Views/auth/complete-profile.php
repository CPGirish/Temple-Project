<?php
declare(strict_types=1);
/** @var string $mode */
/** @var array $pending */
/** @var array $old */
/** @var array $errors */
/** @var string $csrfToken */
/** @var callable $e */
/** @var callable $url */
/** @var callable $asset */
?>
<div class="card card-wide">
    <img class="logo" src="<?= $e($asset('images/skv-logo.png')) ?>" alt="Shri Krishna Vrundavana Houston logo">

    <?php if ($mode === 'link'): ?>
        <h1>Verify Account Ownership</h1>
        <p class="subtitle">
            An SKV Devotee Portal account already exists for <strong><?= $e($pending['email'] ?? '') ?></strong>.
            To securely link your Google Sign-In, please confirm your existing account password.
        </p>

        <?php if (!empty($errors['existing_password'])): ?>
            <div class="alert alert-error" role="alert"><?= $e($errors['existing_password']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= $e($url('/complete-profile')) ?>">
            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">

            <div class="field">
                <label for="link-password">Existing Account Password <span class="req" aria-hidden="true">*</span></label>
                <div class="password-wrap">
                    <input id="link-password" name="existing_password" type="password" autocomplete="current-password" required>
                    <button type="button" class="toggle-pw" data-target="link-password" aria-label="Show password" aria-pressed="false">Show</button>
                </div>
            </div>

            <button type="submit" class="btn primary full">Verify &amp; Link Google Account</button>
        </form>

        <p class="auth-switch"><a href="<?= $e($url('/forgot-password')) ?>">Forgot your existing password?</a> · <a href="<?= $e($url('/login')) ?>">Cancel</a></p>
    <?php else: ?>
        <h1>Complete your profile</h1>
        <p class="subtitle">Signed in with Google as <strong><?= $e($pending['email'] ?? '') ?></strong>. Please provide the required details below to finish creating your SKV account.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">Please correct the highlighted fields below.</div>
        <?php endif; ?>

        <p class="required-note"><span class="req">*</span> Required fields</p>

        <form method="post" action="<?= $e($url('/complete-profile')) ?>" novalidate>
            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">

            <div class="field">
                <label for="gp-email">Verified Google Email</label>
                <input id="gp-email" type="email" value="<?= $e($pending['email'] ?? '') ?>" readonly disabled>
            </div>

            <div class="field">
                <label for="gp-first-name">First Name <span class="req" aria-hidden="true">*</span></label>
                <input id="gp-first-name" name="first_name" type="text" autocomplete="given-name" maxlength="80" value="<?= $e($old['first_name'] ?? '') ?>" required>
                <?php if (!empty($errors['first_name'])): ?><div class="field-error"><?= $e($errors['first_name']) ?></div><?php endif; ?>
            </div>

            <div class="field">
                <label for="gp-last-name">Last Name <span class="req" aria-hidden="true">*</span></label>
                <input id="gp-last-name" name="last_name" type="text" autocomplete="family-name" maxlength="80" value="<?= $e($old['last_name'] ?? '') ?>" required>
                <?php if (!empty($errors['last_name'])): ?><div class="field-error"><?= $e($errors['last_name']) ?></div><?php endif; ?>
            </div>

            <div class="field">
                <label for="gp-phone">Phone Number <span class="req" aria-hidden="true">*</span></label>
                <input id="gp-phone" name="phone" type="tel" autocomplete="tel" placeholder="(832) 555-0199" value="<?= $e($old['phone'] ?? '') ?>" required>
                <?php if (!empty($errors['phone'])): ?><div class="field-error"><?= $e($errors['phone']) ?></div><?php endif; ?>
            </div>

            <div class="address-fields">
                <div class="field">
                    <label for="gp-street">Street Address <small>(optional)</small></label>
                    <input id="gp-street" name="street_address" type="text" autocomplete="street-address" maxlength="180" placeholder="Start typing your address..." value="<?= $e($old['street_address'] ?? '') ?>">
                </div>

                <div class="address-row">
                    <div class="field">
                        <label for="gp-city">City</label>
                        <input id="gp-city" name="city" type="text" autocomplete="address-level2" maxlength="80" placeholder="City" value="<?= $e($old['city'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="gp-state">State</label>
                        <input id="gp-state" name="state" type="text" autocomplete="address-level1" maxlength="60" placeholder="State" value="<?= $e($old['state'] ?? '') ?>">
                    </div>
                </div>

                <div class="field">
                    <label for="gp-zip">ZIP Code</label>
                    <input id="gp-zip" name="zip_code" type="text" autocomplete="postal-code" inputmode="numeric" maxlength="10" placeholder="ZIP Code" value="<?= $e($old['zip_code'] ?? '') ?>">
                    <?php if (!empty($errors['zip_code'])): ?><div class="field-error"><?= $e($errors['zip_code']) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="field">
                <label class="checkbox-inline">
                    <input type="checkbox" name="terms_accepted" value="1" <?= !empty($old['terms_accepted']) ? 'checked' : '' ?> required>
                    <span>I agree to the Terms and Privacy Policy <span class="req" aria-hidden="true">*</span></span>
                </label>
                <?php if (!empty($errors['terms_accepted'])): ?><div class="field-error"><?= $e($errors['terms_accepted']) ?></div><?php endif; ?>
            </div>

            <button type="submit" class="btn primary full">Complete Registration</button>
        </form>

        <p class="auth-switch"><a href="<?= $e($url('/login')) ?>">Cancel and return to Sign In</a></p>
    <?php endif; ?>
</div>
