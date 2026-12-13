<?php
declare(strict_types=1);
/** @var array $user */
/** @var bool $hasLocalPassword */
/** @var bool $hasGoogleLinked */
/** @var string $formattedPhone */
/** @var array $errors */
/** @var array $passwordErrors */
/** @var array $old */
/** @var string $csrfToken */
/** @var callable $e */
/** @var callable $url */
?>
<h1>My Profile</h1>

<div class="profile-grid">
    <section class="panel" aria-labelledby="profile-details-heading">
        <h2 id="profile-details-heading">Personal Details</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">Please correct the highlighted fields below.</div>
        <?php endif; ?>

        <form method="post" action="<?= $e($url('/profile/update')) ?>" novalidate>
            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">

            <div class="address-row">
                <div class="field">
                    <label for="prof-first-name">First Name <span class="req" aria-hidden="true">*</span></label>
                    <input id="prof-first-name" name="first_name" type="text" autocomplete="given-name" maxlength="80" value="<?= $e($old['first_name'] ?? $user['first_name'] ?? '') ?>" required>
                    <?php if (!empty($errors['first_name'])): ?><div class="field-error"><?= $e($errors['first_name']) ?></div><?php endif; ?>
                </div>
                <div class="field">
                    <label for="prof-last-name">Last Name <span class="req" aria-hidden="true">*</span></label>
                    <input id="prof-last-name" name="last_name" type="text" autocomplete="family-name" maxlength="80" value="<?= $e($old['last_name'] ?? $user['last_name'] ?? '') ?>" required>
                    <?php if (!empty($errors['last_name'])): ?><div class="field-error"><?= $e($errors['last_name']) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="field">
                <label for="prof-email">Email Address <small>(read-only)</small></label>
                <input id="prof-email" type="email" value="<?= $e($user['email'] ?? '') ?>" readonly disabled>
                <?php if ($hasGoogleLinked): ?>
                    <small class="field-hint">Google Sign-In is connected to this account.</small>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="prof-phone">Phone Number <span class="req" aria-hidden="true">*</span></label>
                <input id="prof-phone" name="phone" type="tel" autocomplete="tel" value="<?= $e($old['phone'] ?? $formattedPhone) ?>" required>
                <?php if (!empty($errors['phone'])): ?><div class="field-error"><?= $e($errors['phone']) ?></div><?php endif; ?>
            </div>

            <div class="address-fields">
                <div class="field">
                    <label for="prof-street">Street Address</label>
                    <input id="prof-street" name="street_address" type="text" autocomplete="street-address" maxlength="180" placeholder="Start typing your address..." value="<?= $e($old['street_address'] ?? $user['street_address'] ?? '') ?>">
                </div>

                <div class="address-row">
                    <div class="field">
                        <label for="prof-city">City</label>
                        <input id="prof-city" name="city" type="text" autocomplete="address-level2" maxlength="80" placeholder="City" value="<?= $e($old['city'] ?? $user['city'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="prof-state">State</label>
                        <input id="prof-state" name="state" type="text" autocomplete="address-level1" maxlength="60" placeholder="State" value="<?= $e($old['state'] ?? $user['state'] ?? '') ?>">
                    </div>
                </div>

                <div class="field">
                    <label for="prof-zip">ZIP Code</label>
                    <input id="prof-zip" name="zip_code" type="text" autocomplete="postal-code" inputmode="numeric" maxlength="10" placeholder="ZIP Code" value="<?= $e($old['zip_code'] ?? $user['zip_code'] ?? '') ?>">
                    <?php if (!empty($errors['zip_code'])): ?><div class="field-error"><?= $e($errors['zip_code']) ?></div><?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn primary">Save Profile</button>
        </form>
    </section>

    <section class="panel" aria-labelledby="profile-security-heading">
        <h2 id="profile-security-heading"><?= $hasLocalPassword ? 'Change Password' : 'Local Portal Password (Optional)' ?></h2>

        <?php if (!$hasLocalPassword): ?>
            <p class="note-muted">You currently sign in with Google. You do not need a local password to use the portal or edit your profile, but you may optionally set one below.</p>
        <?php endif; ?>

        <?php if (!empty($passwordErrors)): ?>
            <div class="alert alert-error" role="alert">Please correct the password fields below.</div>
        <?php endif; ?>

        <form method="post" action="<?= $e($url('/profile/change-password')) ?>" novalidate>
            <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">

            <?php if ($hasLocalPassword): ?>
                <div class="field">
                    <label for="cur-password">Current Password <span class="req" aria-hidden="true">*</span></label>
                    <div class="password-wrap">
                        <input id="cur-password" name="current_password" type="password" autocomplete="current-password" required>
                        <button type="button" class="toggle-pw" data-target="cur-password" aria-label="Show password" aria-pressed="false">Show</button>
                    </div>
                    <?php if (!empty($passwordErrors['current_password'])): ?><div class="field-error"><?= $e($passwordErrors['current_password']) ?></div><?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="field">
                <label for="new-password">New Password <span class="req" aria-hidden="true">*</span></label>
                <div class="password-wrap">
                    <input id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="12" required>
                    <button type="button" class="toggle-pw" data-target="new-password" aria-label="Show password" aria-pressed="false">Show</button>
                </div>
                <small class="field-hint">Must be at least 12 characters.</small>
                <?php if (!empty($passwordErrors['new_password'])): ?><div class="field-error"><?= $e($passwordErrors['new_password']) ?></div><?php endif; ?>
            </div>

            <div class="field">
                <label for="confirm-new-password">Confirm New Password <span class="req" aria-hidden="true">*</span></label>
                <div class="password-wrap">
                    <input id="confirm-new-password" name="confirm_password" type="password" autocomplete="new-password" minlength="12" required>
                    <button type="button" class="toggle-pw" data-target="confirm-new-password" aria-label="Show password" aria-pressed="false">Show</button>
                </div>
                <?php if (!empty($passwordErrors['confirm_password'])): ?><div class="field-error"><?= $e($passwordErrors['confirm_password']) ?></div><?php endif; ?>
            </div>

            <button type="submit" class="btn primary"><?= $hasLocalPassword ? 'Update Password' : 'Set Local Password' ?></button>
        </form>

        <hr class="divider">

        <div class="signout-box">
            <h3>Sign Out</h3>
            <p class="note-muted">Sign out from this browser and revoke your current persistent login token.</p>
            <form method="post" action="<?= $e($url('/logout')) ?>">
                <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                <button type="submit" class="btn">Logout</button>
            </form>
        </div>
    </section>
</div>
