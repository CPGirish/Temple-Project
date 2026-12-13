<?php
declare(strict_types=1);
/** @var string $pageTitle */
/** @var string $appName */
/** @var string $templeWebsiteUrl */
/** @var string $breadcrumb */
/** @var string $activeNav */
/** @var array $user */
/** @var array $flashes */
/** @var string $content */
/** @var string $csrfToken */
/** @var callable $e */
/** @var callable $url */
/** @var callable $asset */

$fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));$initials = strtoupper(
    mb_substr((string) ($user['first_name'] ?? 'D'), 0, 1, 'UTF-8') . mb_substr((string) ($user['last_name'] ?? ''), 0, 1, 'UTF-8')
);
$isSevaGroupActive = in_array($activeNav ?? '', ['pooja-services', 'annual-pooja'], true);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($pageTitle ?? 'Dashboard') ?> &middot; <?= $e($appName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&display=swap">
    <link rel="stylesheet" href="<?= $e($asset('css/portal.css')) ?>">
</head>
<body class="portal">
<a class="skip-link" href="#main-content">Skip to main content</a>

<div class="shell">
    <aside class="side" aria-label="Portal Navigation">
        <a class="brand" href="<?= $e($url('/dashboard')) ?>">
            <img src="<?= $e($asset('images/skv-logo.png')) ?>" alt="Official SKV Houston logo">
            <span><b>SKV TEMPLE</b><br><small>Houston</small></span>
        </a>

        <nav class="menu" aria-label="Main Menu">
            <a class="menu-link <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>" href="<?= $e($url('/dashboard')) ?>" <?= ($activeNav ?? '') === 'dashboard' ? 'aria-current="page"' : '' ?>>
                <img class="mi" src="<?= $e($asset('icons/dashboard.png')) ?>" alt="">
                <span>Dashboard</span>
            </a>

            <div class="menu-group <?= $isSevaGroupActive ? 'is-open' : '' ?>" data-submenu-group="book-seva">
                <button
                    type="button"
                    class="menu-link menu-link-toggle <?= $isSevaGroupActive ? 'active' : '' ?>"
                    aria-expanded="<?= $isSevaGroupActive ? 'true' : 'false' ?>"
                    aria-controls="submenu-book-seva"
                    data-submenu-toggle="submenu-book-seva"
                >
                    <img class="mi" src="<?= $e($asset('icons/book-seva.png')) ?>" alt="">
                    <span class="menu-link-label">Book Seva</span>
                    <span class="submenu-chevron" aria-hidden="true">&#9662;</span>
                </button>

                <div id="submenu-book-seva" class="submenu-list">
                    <a class="submenu-link <?= ($activeNav ?? '') === 'pooja-services' ? 'active' : '' ?>" href="<?= $e($url('/pooja-services')) ?>" <?= ($activeNav ?? '') === 'pooja-services' ? 'aria-current="page"' : '' ?>>
                        <span>Pooja Services</span>
                    </a>
                    <a class="submenu-link <?= ($activeNav ?? '') === 'annual-pooja' ? 'active' : '' ?>" href="<?= $e($url('/annual-pooja')) ?>" <?= ($activeNav ?? '') === 'annual-pooja' ? 'aria-current="page"' : '' ?>>
                        <span>Annual Pooja</span>
                    </a>
                </div>
            </div>

            <a class="menu-link <?= ($activeNav ?? '') === 'my-sevas' ? 'active' : '' ?>" href="<?= $e($url('/my-sevas')) ?>" <?= ($activeNav ?? '') === 'my-sevas' ? 'aria-current="page"' : '' ?>>
                <img class="mi" src="<?= $e($asset('icons/my-sevas.png')) ?>" alt="">
                <span>My Sevas</span>
            </a>

            <a class="menu-link <?= ($activeNav ?? '') === 'family' ? 'active' : '' ?>" href="<?= $e($url('/my-family')) ?>" <?= ($activeNav ?? '') === 'family' ? 'aria-current="page"' : '' ?>>
                <img class="mi" src="<?= $e($asset('icons/my-family.png')) ?>" alt="">
                <span>My Family</span>
            </a>
            <?php if (($user['role'] ?? 'devotee') === 'admin'): ?>
                <div class="menu-section-divider" aria-hidden="true">Admin</div>
                <a class="menu-link <?= ($activeNav ?? '') === 'admin-services' ? 'active' : '' ?>" href="<?= $e($url('/admin/pooja-services')) ?>" <?= ($activeNav ?? '') === 'admin-services' ? 'aria-current="page"' : '' ?>>
                    <img class="mi" src="<?= $e($asset('icons/my-sevas.png')) ?>" alt="">
                    <span>Admin &mdash; Pooja Services</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="account">
            <a class="account-profile <?= ($activeNav ?? '') === 'profile' ? 'active' : '' ?>" href="<?= $e($url('/profile')) ?>" <?= ($activeNav ?? '') === 'profile' ? 'aria-current="page"' : '' ?>>
                <span class="user-avatar" aria-hidden="true"><?= $e($initials) ?></span>
                <span class="account-meta">
                    <span class="account-name"><?= $e($fullName) ?></span>
                    <small>Profile</small>
                </span>
            </a>
            <form method="post" action="<?= $e($url('/logout')) ?>" class="logout-form">
                <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                <button type="submit" class="logout-btn">
                    <span class="logout-icon" aria-hidden="true">&#8618;</span>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="portal-column">
        <header class="mobilebrand">
            <img src="<?= $e($asset('images/skv-logo.png')) ?>" alt="Official SKV Houston logo">
            <b>SKV Temple Houston</b>
        </header>

        <main id="main-content" class="content">
            <div class="topline">
                <span class="crumb">Devotee Portal / <?= $e($breadcrumb ?? $pageTitle ?? 'Dashboard') ?></span>
                <div class="topline-actions">
                    <span class="tag"><strong><?= $e($user['first_name'] ?? 'Devotee') ?></strong></span>
                    <form method="post" action="<?= $e($url('/logout')) ?>" class="topbar-logout-form">
                        <input type="hidden" name="_csrf_token" value="<?= $e($csrfToken) ?>">
                        <button type="submit" class="topbar-logout-btn">Logout</button>
                    </form>
                </div>
            </div>

            <?php if (!empty($flashes)): ?>
                <div class="flash-stack" role="status" aria-live="polite">
                    <?php foreach ($flashes as $type =>$msg): ?>
                        <div class="alert alert-<?= $e($type) ?>"><?= $e($msg) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </main>

        <footer class="portal-footer">
            <div>
                Sri Krishna Vrindavana, Houston &middot;
                <a href="<?= $e($templeWebsiteUrl ?? 'https://skvhouston.org/') ?>" target="_blank" rel="noopener noreferrer">Temple Website</a>
            </div>
            <div class="footer-sub">10251 Synott Rd, Sugar Land, TX 77498</div>
            <div class="footer-copyright">Copyright &copy; <?= date('Y') ?> Sri Krishna Vrindavana, Houston. All rights reserved.</div>
        </footer>
    </div>

    <nav class="bottom" aria-label="Mobile Navigation">
        <a class="bottom-link <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>" href="<?= $e($url('/dashboard')) ?>" <?= ($activeNav ?? '') === 'dashboard' ? 'aria-current="page"' : '' ?>>
            <img class="mi" src="<?= $e($asset('icons/dashboard.png')) ?>" alt="">
            <span>Home</span>
        </a>
        <button type="button" class="bottom-link bottom-link-btn <?= $isSevaGroupActive ? 'active' : '' ?>" data-open-seva-chooser="1">
            <img class="mi" src="<?= $e($asset('icons/book-seva.png')) ?>" alt="">
            <span>Book Seva</span>
        </button>
        <a class="bottom-link <?= ($activeNav ?? '') === 'my-sevas' ? 'active' : '' ?>" href="<?= $e($url('/my-sevas')) ?>" <?= ($activeNav ?? '') === 'my-sevas' ? 'aria-current="page"' : '' ?>>
            <img class="mi" src="<?= $e($asset('icons/my-sevas.png')) ?>" alt="">
            <span>My Sevas</span>
        </a>
        <a class="bottom-link <?= ($activeNav ?? '') === 'family' ? 'active' : '' ?>" href="<?= $e($url('/my-family')) ?>" <?= ($activeNav ?? '') === 'family' ? 'aria-current="page"' : '' ?>>
            <img class="mi" src="<?= $e($asset('icons/my-family.png')) ?>" alt="">
            <span>Family</span>
        </a>
        <?php if (strtolower((string) ($user['role'] ?? 'devotee')) === 'admin'): ?>
            <a class="bottom-link <?= ($activeNav ?? '') === 'admin-services' ? 'active' : '' ?>" href="<?= $e($url('/admin/pooja-services')) ?>" <?= ($activeNav ?? '') === 'admin-services' ? 'aria-current="page"' : '' ?>>
                <span class="mobile-admin-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        <polyline points="9 12 11 14 15 10"/>
                    </svg>
                </span>
                <span>Admin</span>
            </a>
        <?php endif; ?>
        <a class="bottom-link <?= ($activeNav ?? '') === 'profile' ? 'active' : '' ?>" href="<?= $e($url('/profile')) ?>" <?= ($activeNav ?? '') === 'profile' ? 'aria-current="page"' : '' ?>>
            <span class="mobile-avatar" aria-hidden="true"><?= $e($initials) ?></span>
            <span>Account</span>
        </a>
    </nav>
</div>

<dialog id="bookSevaChooserModal" class="seva-modal seva-chooser-modal" aria-labelledby="bookSevaChooserTitle">
    <div class="seva-modal-header">
        <h2 id="bookSevaChooserTitle">Book Seva</h2>
        <button type="button" class="modal-close-btn" id="closeBookSevaChooser" aria-label="Close">&times;</button>
    </div>
    <div class="seva-modal-body">
        <p class="muted-note" style="margin-top:0;">Select a Seva category to continue:</p>
        <div class="seva-chooser-grid">
            <a class="seva-chooser-option" href="<?= $e($url('/pooja-services')) ?>">
                <strong>Pooja Services</strong>
                <small>Request temple daily &amp; special pooja services</small>
            </a>
            <a class="seva-chooser-option" href="<?= $e($url('/annual-pooja')) ?>">
                <strong>Annual Pooja</strong>
                <small>Sponsor annual pooja &amp; year-long sevas</small>
            </a>
        </div>
    </div>
</dialog>

<script src="<?= $e($asset('js/portal.js')) ?>" defer></script>
</body>
</html>