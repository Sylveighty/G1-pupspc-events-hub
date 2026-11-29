<?php
/**
 * Public layout, top half. Set these before including:
 *   $pageTitle  shown in the browser tab (optional)
 *   $activeNav  'home', 'events', 'organizations', 'about', 'my-registrations', 'profile', 'login', 'register'
 */
$pageTitle = $pageTitle ?? '';
$activeNav = $activeNav ?? '';
$siteOrg = default_org();
$isLoggedIn = isset($_SESSION['user_id']);
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle !== '' ? $pageTitle . ' | ' . APP_NAME : APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <script>document.documentElement.className = document.documentElement.className.replace('no-js', 'js');</script>
    <script src="<?= e(url('assets/js/main.js')) ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
    <div class="container">
        <a class="site-name" href="<?= e(url('index.php')) ?>"><?= e(APP_NAME) ?></a>
        <nav class="site-nav" aria-label="Main">
            <ul>
                <li><a href="<?= e(url('index.php')) ?>"<?= nav_current('home', $activeNav) ?>>Home</a></li>
                <li><a href="<?= e(url('events.php')) ?>"<?= nav_current('events', $activeNav) ?>>Events</a></li>
                <?php if (active_org_count() > 1): ?>
                    <li><a href="<?= e(url('organizations.php')) ?>"<?= nav_current('organizations', $activeNav) ?>>Organizations</a></li>
                <?php endif; ?>
                <li><a href="<?= e(url('about.php')) ?>"<?= nav_current('about', $activeNav) ?>>About</a></li>
                <?php if ($isLoggedIn): ?>
                    <li><a href="<?= e(url('my-registrations.php')) ?>"<?= nav_current('my-registrations', $activeNav) ?>>My Registrations</a></li>
                    <li><a href="<?= e(url('profile.php')) ?>"<?= nav_current('profile', $activeNav) ?>>Profile</a></li>
                    <?php if (is_admin()): ?>
                        <li><a href="<?= e(url('admin/index.php')) ?>">Admin panel</a></li>
                    <?php endif; ?>
                    <li>
                        <form class="inline-form" method="post" action="<?= e(url('logout.php')) ?>">
                            <?= csrf_field() ?>
                            <button class="link-button" type="submit">Log out</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a href="<?= e(url('login.php')) ?>"<?= nav_current('login', $activeNav) ?>>Log in</a></li>
                    <li><a href="<?= e(url('register.php')) ?>"<?= nav_current('register', $activeNav) ?>>Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main id="main" class="container">
    <?php require APP_ROOT . '/includes/flash.php'; ?>
