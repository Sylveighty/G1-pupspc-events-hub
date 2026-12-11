<?php
/**
 * Public layout, top half. Set these before including:
 *   $pageTitle  shown in the browser tab (optional)
 *   $activeNav  'home', 'events', 'organizations', 'about', 'my-registrations', 'profile', 'login', 'register'
 *
 * Pages print their own sections inside <main>; wrap content in .container.
 */
$pageTitle = $pageTitle ?? '';
$activeNav = $activeNav ?? '';
$siteOrg = default_org();
$isLoggedIn = isset($_SESSION['user_id']);
[$brandName, $brandSub] = brand_lines();
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle !== '' ? $pageTitle . ' | ' . APP_NAME : APP_NAME) ?></title>
    <link rel="icon" href="<?= e(url('assets/img/favicon.ico')) ?>" sizes="16x16 32x32 48x48">
    <link rel="icon" type="image/png" href="<?= e(url('assets/img/favicon-32.png')) ?>" sizes="32x32">
    <link rel="apple-touch-icon" href="<?= e(url('assets/img/apple-touch-icon.png')) ?>">
    <link rel="manifest" href="<?= e(url('manifest.json')) ?>">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#18181b" media="(prefers-color-scheme: dark)">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
    <?= head_boot_script() ?>
    <script src="<?= e(asset_url('assets/js/main.js')) ?>" defer></script>
</head>
<body<?= body_data_attrs() ?>>
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
    <div class="container">
        <div class="header-bar">
            <a class="brand" href="<?= e(url('index.php')) ?>">
                <img class="brand-mark" src="<?= e(url(brand_logo($siteOrg))) ?>" alt="" width="40" height="40">
                <span class="brand-text">
                    <span class="brand-name"><?= e($brandName) ?></span>
                    <?php if ($brandSub !== ''): ?><span class="brand-sub"><?= e($brandSub) ?></span><?php endif; ?>
                </span>
            </a>

            <button class="btn btn-sm nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>Menu</button>

            <nav class="site-nav" id="site-nav" aria-label="Main">
                <ul class="nav-list">
                    <li><a href="<?= e(url('events.php')) ?>"<?= nav_current('events', $activeNav) ?>>Discover</a></li>
                    <?php if (active_org_count() > 1): ?>
                        <li><a href="<?= e(url('organizations.php')) ?>"<?= nav_current('organizations', $activeNav) ?>>Organizations</a></li>
                    <?php endif; ?>
                    <?php if ($isLoggedIn): ?>
                        <li><a href="<?= e(url('my-registrations.php')) ?>"<?= nav_current('my-registrations', $activeNav) ?>>My registrations</a></li>
                    <?php endif; ?>
                    <li><a href="<?= e(url('about.php')) ?>"<?= nav_current('about', $activeNav) ?>>About</a></li>
                    <?php if ($isLoggedIn): ?>
                        <li><a href="<?= e(url('profile.php')) ?>"<?= nav_current('profile', $activeNav) ?>>Profile</a></li>
                    <?php endif; ?>
                </ul>
                <ul class="nav-list nav-account">
                    <li class="js-only"><button class="link-button theme-toggle js-only" type="button" data-theme-toggle>Theme: Auto</button></li>
                    <?php if ($isLoggedIn): ?>
                        <?php if (is_admin()): ?>
                            <li><a class="btn btn-sm" href="<?= e(url('admin/index.php')) ?>">Officer panel</a></li>
                        <?php endif; ?>
                        <li>
                            <form class="inline-form" method="post" action="<?= e(url('logout.php')) ?>">
                                <?= csrf_field() ?>
                                <button class="link-button" type="submit">Log out</button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li><a class="btn btn-sm" href="<?= e(url('login.php')) ?>"<?= nav_current('login', $activeNav) ?>>Sign in</a></li>
                        <li><a class="btn btn-sm btn-primary" href="<?= e(url('register.php')) ?>"<?= nav_current('register', $activeNav) ?>>Create account</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </div>
</header>

<main id="main" class="site-main">
    <?php require APP_ROOT . '/includes/flash.php'; ?>
