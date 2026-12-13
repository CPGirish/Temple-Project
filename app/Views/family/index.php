<?php
declare(strict_types=1);
/** @var array $members */
/** @var array $nakshatras */
/** @var array $rashis */
/** @var array $old */
/** @var array $errors */
/** @var string $csrfToken */
/** @var callable $e */
/** @var callable $url */

$rashis = $rashis ?? (require dirname(__DIR__, 3) . '/config/rashis.php');
?>
<h1>My Family</h1>

<div class="familyCard">
    <h2>Family stars</h2>
    <p>Save your family members, birth stars (Nakshatras), Rashi, and Gothra in your Sri Krishna Vrindavana Devotee Portal profile.</p>

    <div class="familyList">
        <?php if (empty($members)): ?>
            <p class="empty-state">No family members added yet. Add yourself or your family members below.</p>
        <?php else: ?>
            <?php foreach ($members as $member): ?>
                <?php
                    $initial = strtoupper(mb_substr((string) $member['member_name'], 0, 1, 'UTF-8'));
                    $metaParts = [(string) $member['birth_star']];
                    if (!empty($member['rashi'])) {
                        $rashiKey = (string) $member['rashi'];
                        $metaParts[] = 'Rashi: ' . ($rashis[$rashiKey] ?? $rashiKey);
                    }
                    if (!empty($member['gothra'])) {
                        $metaParts[] = 'Gothra: ' . (string) $member['gothra'];
                    }
                ?>
                <div class="familyRow">
                    <span class="avatar" aria-hidden="true"><?= $e($initial) ?></span>
                    <div class="familyInfo">
                        <b><?= $e($member['member_name']) ?></b>
                        <?php if (!empty($member['relationship'])): ?>
                            <span> · <?= $e($member['relationship']) ?></span>
                        <?php endif; ?>
                        <small><?= $e(implode(' · ', $metaParts)) ?></small>
                    </div>
                    <form method="post" action="<?= $e($url('/my-family/remove')) ?>" data-confirm-remove="<?= $e($member['member_name']) ?>">
                        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                        <input type="hidden" name="member_id" value="<?= (int) $member['id'] ?>">
                        <button type="submit" class="removeMember">Remove</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <h3>+ Add someone</h3>

    <form method="post" action="<?= $e($url('/my-family/add')) ?>" novalidate>
        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">

        <div class="field">
            <label for="member_name">Name <span class="req" aria-hidden="true">*</span></label>
            <input id="member_name" name="member_name" type="text" maxlength="120" value="<?= $e($old['member_name'] ?? '') ?>" required>
            <?php if (!empty($errors['member_name'])): ?><div class="field-error"><?= $e($errors['member_name']) ?></div><?php endif; ?>
        </div>

        <div class="field">
            <label for="relationship">Relation <small>(optional)</small></label>
            <input id="relationship" name="relationship" type="text" maxlength="80" placeholder="Daughter, father, myself" value="<?= $e($old['relationship'] ?? '') ?>">
            <?php if (!empty($errors['relationship'])): ?><div class="field-error"><?= $e($errors['relationship']) ?></div><?php endif; ?>
        </div>

        <div class="field">
            <label for="birth_star">Birth Star <span class="req" aria-hidden="true">*</span></label>
            <select id="birth_star" name="birth_star" required>
                <option value="">Choose a star</option>
                <?php foreach ($nakshatras as $star): ?>
                    <option value="<?= $e($star) ?>" <?= ($old['birth_star'] ?? '') === $star ? 'selected' : '' ?>><?= $e($star) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['birth_star'])): ?><div class="field-error"><?= $e($errors['birth_star']) ?></div><?php endif; ?>
        </div>

        <div class="field">
            <label for="rashi">Rashi <small>(optional)</small></label>
            <select id="rashi" name="rashi">
                <option value="">Choose a rashi</option>
                <?php foreach ($rashis as $rashiValue => $rashiLabel): ?>
                    <option value="<?= $e($rashiValue) ?>" <?= ($old['rashi'] ?? '') === $rashiValue ? 'selected' : '' ?>><?= $e($rashiLabel) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['rashi'])): ?><div class="field-error"><?= $e($errors['rashi']) ?></div><?php endif; ?>
        </div>

        <div class="field">
            <label for="gothra">Gothra <small>(optional)</small></label>
            <input id="gothra" name="gothra" type="text" maxlength="100" placeholder="e.g., Bharadwaja, Kashyapa" value="<?= $e($old['gothra'] ?? '') ?>">
            <?php if (!empty($errors['gothra'])): ?><div class="field-error"><?= $e($errors['gothra']) ?></div><?php endif; ?>
        </div>

        <button type="submit" class="familyAdd">Add to family</button>
    </form>

    <p class="demoNote">Monthly birth-star reminders will be enabled once a validated temple Panchangam calendar (America/Chicago) is integrated.</p>
</div>