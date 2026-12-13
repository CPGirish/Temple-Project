<?php
declare(strict_types=1);
/** @var array $user */
/** @var array $sponsorRows */
/** @var string $pageTitle */
/** @var string $pageSubtitle */
/** @var string $sevaType */
/** @var string $sevaLabel */
/** @var string $jotformUrl */
/** @var string $jotformId */
/** @var callable $e */
/** @var callable $url */
?>
<div class="page-head-row">
    <div>
        <h1><?= $e($pageTitle ?? 'Book Seva') ?></h1>
        <p class="welcome-text"><?= $e($pageSubtitle ?? 'Your profile and family Nakshatra details have been pre-filled below.') ?></p>
    </div>
    <a class="btn" href="<?= $e($url('/my-sevas')) ?>">View My Sevas</a>
</div>

<div class="seva-quick-tabs" role="navigation" aria-label="Seva Categories">
    <a class="seva-tab <?= ($sevaType ?? '') === 'pooja_services' ? 'active' : '' ?>" href="<?= $e($url('/pooja-services')) ?>">Pooja Services</a>
    <a class="seva-tab <?= ($sevaType ?? '') === 'annual_pooja' ? 'active' : '' ?>" href="<?= $e($url('/annual-pooja')) ?>">Annual Pooja</a>
    <a class="seva-tab <?= ($sevaType ?? '') === 'upcoming_event' ? 'active' : '' ?>" href="<?= $e($url('/upcoming-seva')) ?>">Upcoming Event</a>
</div>

<!-- <div class="prefill-summary-card">
    <div class="prefill-summary-header">
        <strong>Pre-filled Seva Sponsor Details (Up to 5 Family Members)</strong>
        <a href="<?= $e($url('/my-family')) ?>">Update in My Family</a>
    </div>

    <?php if (empty($sponsorRows)): ?>
        <p class="muted-note">
            No family members saved yet. <a href="<?= $e($url('/my-family')) ?>">Add family members &amp; birth stars</a> to auto-fill the sponsor details automatically.
        </p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="sevas-table prefill-mini-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Gothra</th>
                        <th>Star</th>
                        <th>Rashi</th>
                        <th>Name</th>
                        <th>Relationship</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sponsorRows as $idx => $row): ?>
                        <tr>
                            <td><?= (int) ($idx + 1) ?>)</td>
                            <td><?= $row['gothra'] !== '' ? $e($row['gothra']) : '<span class="muted-note">Enter in form</span>' ?></td>
                            <td><strong><?= $e($row['star']) ?></strong></td>
                            <td><?= $row['rashi'] !== '' ? $e($row['rashi']) : '<span class="muted-note">Enter in form</span>' ?></td>
                            <td><?= $e($row['name']) ?></td>
                            <td><?= $e($row['relationship']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div> -->

<div class="jotform-embed-card">
    <iframe
        id="JotFormIFrame-<?= $e($jotformId) ?>"
        data-jotform-embed="1"
        title="Sri Krishna Vrindavana Houston - <?= $e($sevaLabel ?? 'Seva') ?>"
        src="<?= $e($jotformUrl) ?>"
        allow="geolocation; microphone; camera; fullscreen; payment"
        style="width:100%;min-height:1250px;border:0;"
        scrolling="yes"
    ></iframe>
</div>