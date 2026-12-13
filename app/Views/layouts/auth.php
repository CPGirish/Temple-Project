<?php
declare(strict_types=1);
/** @var string $pageTitle */
/** @var string $appName */
/** @var string $templeWebsiteUrl */
/** @var array $flashes */
/** @var string $content */
/** @var callable $e */
/** @var callable $url */
/** @var callable $asset */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($pageTitle ?? 'Sign In') ?> · <?= $e($appName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&display=swap">
    <link rel="stylesheet" href="<?= $e($asset('css/portal.css')) ?>">
</head>
<body class="auth-page">
<a class="skip-link" href="#main-content">Skip to main content</a>

<header class="auth-header">
    <a class="auth-brand" href="<?= $e($url('/login')) ?>">
        <img src="<?= $e($asset('images/skv-logo.png')) ?>" alt="Shri Krishna Vrundavana Houston official logo">
        <span>
            <strong>Shri Krishna Vrundavana</strong>
            <small>Houston · Devotee Portal</small>
        </span>
    </a>
    <div class="auth-header-actions">
        <a class="btn" href="<?= $e($url('/login')) ?>">Login</a>
        <a class="btn primary" href="<?= $e($url('/register')) ?>">Sign Up</a>
    </div>
</header>

<main id="main-content" class="auth-main">
    <?php if (!empty($flashes)): ?>
        <div class="flash-stack auth-flash-stack" role="status" aria-live="polite">
            <?php foreach ($flashes as $type => $msg): ?>
                <div class="alert alert-<?= $e($type) ?>"><?= $e($msg) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?= $content ?>
</main>

<footer class="auth-footer">
    <div>
        Sri Krishna Vrindavana, Houston ·
        <a href="<?= $e($templeWebsiteUrl) ?>" target="_blank" rel="noopener noreferrer">Return to Temple Website</a>
    </div>
    <div class="footer-sub">10251 Synott Rd, Sugar Land, TX 77498</div>
    <div class="footer-copyright">Copyright &copy; <?= date('Y') ?> Sri Krishna Vrindavana, Houston. All rights reserved.</div>
</footer>

<script src="<?= $e($asset('js/portal.js')) ?>" defer></script>
</body>
</html>
