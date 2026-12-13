<?php
declare(strict_types=1);
/** @var ?string $errorMessage */
/** @var callable $e */
/** @var callable $url */
/** @var callable $asset */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Forbidden · SKV Devotee Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&display=swap">
    <link rel="stylesheet" href="<?= $e($asset('css/portal.css')) ?>">
</head>
<body class="auth-page">
<main class="auth-main">
    <div class="card">
        <img class="logo" src="<?= $e($asset('images/skv-logo.png')) ?>" alt="SKV Houston logo">
        <h1>Security Check Failed</h1>
        <p class="subtitle"><?= $e($errorMessage ?? 'You do not have permission to perform this action.') ?></p>
        <a class="btn primary full" href="<?= $e($url('/login')) ?>">Return to Sign In</a>
    </div>
</main>
<footer class="auth-footer">
    <div class="footer-copyright">Copyright &copy; <?= date('Y') ?> Sri Krishna Vrindavana, Houston. All rights reserved.</div>
</footer>
</body>
</html>
