<?php
/**
 * Admin layout, top half. Set before including:
 *   $pageTitle  page heading and browser tab title
 *   $adminNav   'dashboard', 'events', 'registrations', 'checkin', 'certificates',
 *               'organizations', 'categories', 'venues', 'users'
 *
 * The nav only decides which links to show. Each admin page must still call
 * its own guard (require_admin() / require_super_admin()).
 */
$pageTitle = $pageTitle ?? 'Admin';
$adminNav = $adminNav ?? '';
$adminLinks = [
    'dashboard'     => ['Dashboard', 'admin/index.php'],
    'events'        => ['Events', 'admin/events/index.php'],
    'registrations' => ['Registrations', 'admin/registrations.php'],
    'checkin'       => ['Check-in', 'admin/checkin.php'],
    'certificates'  => ['Certificates', 'admin/certificates.php'],
];
if (($_SESSION['user_role'] ?? '') === 'super_admin') {
    $adminLinks += [
        'organizations' => ['Organizations', 'admin/organizations/index.php'],
        'categories'    => ['Categories', 'admin/categories/index.php'],
        'venues'        => ['Venues', 'admin/venues/index.php'],
        'users'         => ['Users', 'admin/users/index.php'],
    ];
}
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($pageTitle . ' | Admin | ' . APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <script>document.documentElement.className = document.documentElement.className.replace('no-js', 'js');</script>
    <script src="<?= e(url('assets/js/main.js')) ?>" defer></script>
</head>
<body class="admin">
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
    <div class="container">
        <a class="site-name" href="<?= e(url('admin/index.php')) ?>"><?= e(APP_NAME) ?> admin</a>
        <nav class="site-nav" aria-label="Admin">
            <ul>
                <?php foreach ($adminLinks as $key => [$label, $path]): ?>
                    <li><a href="<?= e(url($path)) ?>"<?= nav_current($key, $adminNav) ?>><?= e($label) ?></a></li>
                <?php endforeach; ?>
                <li><a href="<?= e(url('index.php')) ?>">Public site</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li>
                        <form class="inline-form" method="post" action="<?= e(url('admin/logout.php')) ?>">
                            <?= csrf_field() ?>
                            <button class="link-button" type="submit">Log out (<?= e($_SESSION['user_name'] ?? '') ?>)</button>
                        </form>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main id="main" class="container">
    <h1><?= e($pageTitle) ?></h1>
    <?php require APP_ROOT . '/includes/flash.php'; ?>
