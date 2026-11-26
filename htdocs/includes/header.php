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
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <?php require APP_ROOT . '/includes/brand_mark.php'; ?>
            <span>
                <span class="brand-name"><?= e(APP_NAME) ?></span>
                <?php if ($siteOrg): ?>
                    <span class="brand-sub"><?= e($siteOrg['full_name']) ?></span>
                <?php endif; ?>
            </span>
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
            <span class="nav-toggle-bars" aria-hidden="true"></span>
            <span>Menu</span>
        </button>

        <nav class="site-nav" id="site-nav" aria-label="Main">
            <ul class="nav-list">
                <li><a class="nav-link" href="<?= e(url('index.php')) ?>"<?= nav_current('home', $activeNav) ?>>Home</a></li>
                <li><a class="nav-link" href="<?= e(url('events.php')) ?>"<?= nav_current('events', $activeNav) ?>>Events</a></li>
                <?php if (active_org_count() > 1): ?>
                    <li><a class="nav-link" href="<?= e(url('organizations.php')) ?>"<?= nav_current('organizations', $activeNav) ?>>Organizations</a></li>
                <?php endif; ?>
                <li><a class="nav-link" href="<?= e(url('about.php')) ?>"<?= nav_current('about', $activeNav) ?>>About</a></li>
            </ul>
            <ul class="nav-list nav-account">
                <?php if ($isLoggedIn): ?>
                    <li><a class="nav-link" href="<?= e(url('my-registrations.php')) ?>"<?= nav_current('my-registrations', $activeNav) ?>>My Registrations</a></li>
                    <li><a class="nav-link" href="<?= e(url('profile.php')) ?>"<?= nav_current('profile', $activeNav) ?>>Profile</a></li>
                    <li>
                        <form class="inline-form" method="post" action="<?= e(url('logout.php')) ?>">
                            <?= csrf_field() ?>
                            <button class="link-button" type="submit">Log out</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a class="btn btn-ghost" href="<?= e(url('login.php')) ?>"<?= nav_current('login', $activeNav) ?>>Log in</a></li>
                    <li><a class="btn btn-primary" href="<?= e(url('register.php')) ?>"<?= nav_current('register', $activeNav) ?>>Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main id="main" class="site-main">
    <?php require APP_ROOT . '/includes/flash.php'; ?>
