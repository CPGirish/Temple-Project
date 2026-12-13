<?php
declare(strict_types=1);
/** @var array $user */
/** @var string $eventsIframeUrl */
/** @var int $eventsIframeHeight */
/** @var array $templeConfig */
/** @var callable $e */
/** @var callable $url */
/** @var callable $asset */
?>
<h1>Dashboard</h1>
<p class="welcome-text">Namaste, <?= $e($user['first_name'] ?? 'Devotee') ?>! Welcome to Sri Krishna Vrindavana, Houston.</p>

<div class="quick" aria-label="Quick Actions">
    <!-- <button type="button" class="quick-card quick-card-btn" data-open-seva-chooser="1">
        <img src="<?= $e($asset('icons/book-seva.png')) ?>" alt="">
        <span>
            <strong>Book Seva</strong>
            <small>Pooja Services &amp; Annual Pooja</small>
        </span>
    </button> -->
    <a class="quick-card" href="<?= $e($url('/my-family')) ?>">
        <img src="<?= $e($asset('icons/my-family.png')) ?>" alt="">
        <span>
            <strong>My Family</strong>
            <small>Manage family members &amp; birth stars</small>
        </span>
    </a>
    <a
        class="quick-card"
        href="https://skvhouston.org/gallery/"
        target="_blank"
        rel="noopener noreferrer"
        title="Temple Photo Gallery (opens in a new tab)"
    >
        <img src="<?= $e($asset('icons/gallery.png')) ?>" alt="">
        <span>
            <strong>Gallery <span aria-hidden="true">&#8599;</span></strong>
            <small>Temple Photo Gallery</small>
        </span>
    </a>
</div>

<section class="events-section" aria-labelledby="upcoming-events-heading">
    <div class="section-head-row">
        <h2 id="upcoming-events-heading">List of Upcoming Events</h2>
        <a class="btn primary upcoming-seva-btn" href="<?= $e($url('/upcoming-seva')) ?>">
            Book Seva for Upcoming Event
        </a>
    </div>

    <div class="events-iframe-card events-crop-widget">
        <div
            class="events-viewport"
            id="eventsViewport"
            style="--events-visible-height: <?= (int) ($eventsIframeHeight > 0 ? $eventsIframeHeight : 760) ?>px;"
        >
            <div class="events-scaler" id="eventsScaler">
                <div class="events-stage" id="eventsStage">
                    <iframe
                        id="skv-events-iframe"
                        src="<?= $e($eventsIframeUrl) ?>"
                        title="Shri Krishna Vrundavana Houston - Upcoming Events List"
                        loading="lazy"
                        scrolling="no"
                        referrerpolicy="no-referrer-when-downgrade"
                    ></iframe>
                </div>
            </div>
        </div>

        <div class="iframe-fallback">
            <span>Having trouble viewing upcoming events here?</span>
            <a href="https://skvhouston.org/events-list/" target="_blank" rel="noopener noreferrer">View Upcoming Events on skvhouston.org</a>
        </div>
    </div>
</section>

<section class="schedule" aria-label="Temple Timings and Daily Pooja Schedule">
    <div>
        <table>
            <thead>
                <tr>
                    <th colspan="2" scope="colgroup">Timings</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($templeConfig['timings'] as $group): ?>
                    <tr>
                        <td rowspan="<?= count($group['slots']) ?>" class="schedule-day"><?= $e($group['days']) ?></td>
                        <td><?= $e($group['slots'][0]) ?></td>
                    </tr>
                    <?php for ($i = 1; $i < count($group['slots']); $i++): ?>
                        <tr>
                            <td><?= $e($group['slots'][$i]) ?></td>
                        </tr>
                    <?php endfor; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div>
        <table>
            <thead>
                <tr>
                    <th colspan="4" scope="colgroup">Daily Pooja Schedule</th>
                </tr>
            </thead>
            <tbody>
                <tr class="schedule-subhead">
                    <td colspan="2"><?= $e($templeConfig['daily_pooja_schedule']['columns'][0]) ?></td>
                    <td colspan="2"><?= $e($templeConfig['daily_pooja_schedule']['columns'][1]) ?></td>
                </tr>
                <?php foreach ($templeConfig['daily_pooja_schedule']['rows'] as $row): ?>
                    <tr>
                        <td><?= $e($row['fri_wed_time']) ?></td>
                        <td><?= $e($row['fri_wed_pooja']) ?></td>
                        <td><?= $e($row['thu_time']) ?></td>
                        <td><?= $e($row['thu_pooja']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>