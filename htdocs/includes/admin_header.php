<?php
/**
 * Admin layout, top half. Set before including:
 *   $pageTitle  page heading and browser tab title
 *   $adminNav   'dashboard', 'events', 'registrations', 'checkin', 'certificates',
 *               'organizations', 'categories', 'venues', 'users'
 *
 * The sidebar only decides which links to show. Each admin page must still
 * call its own guard (require_admin() / require_super_admin()).
 */
$pageTitle = $pageTitle ?? 'Admin';
$adminNav = $adminNav ?? '';
$siteOrg = default_org();
// $adminPreviewRole is only used by the Stage 2 layout preview while nobody is logged in.
$sidebarRole = $_SESSION['user_role'] ?? ($adminPreviewRole ?? '');
$adminName = $_SESSION['user_name'] ?? '';

$adminLinks = [
    'dashboard'     => ['Dashboard', 'admin/index.php'],
    'events'        => ['Events', 'admin/events/index.php'],
    'registrations' => ['Registrations', 'admin/registrations.php'],
    'checkin'       => ['Check-in', 'admin/checkin.php'],
    'certificates'  => ['Certificates', 'admin/certificates.php'],
];
$superAdminLinks = [
    'organizations' => ['Organizations', 'admin/organizations/index.php'],
    'categories'    => ['Categories', 'admin/categories/index.php'],
    'venues'        => ['Venues', 'admin/venues/index.php'],
    'users'         => ['Users', 'admin/users/index.php'],
];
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
<body class="admin-body">
<a class="skip-link" href="#main">Skip to content</a>

<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
        <a class="sidebar-brand" href="<?= e(url('admin/index.php')) ?>">
            <?php require APP_ROOT . '/includes/brand_mark.php'; ?>
            <span><?= e(APP_NAME) ?><small>Admin panel</small></span>
        </a>

        <nav class="sidebar-section">
            <p class="sidebar-heading">Manage</p>
            <ul class="sidebar-nav">
                <?php foreach ($adminLinks as $key => [$label, $path]): ?>
                    <li><a class="sidebar-link" href="<?= e(url($path)) ?>"<?= nav_current($key, $adminNav) ?>><?= e($label) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <?php if ($sidebarRole === 'super_admin'): ?>
            <nav class="sidebar-section" aria-label="Site administration">
                <p class="sidebar-heading">Site settings</p>
                <ul class="sidebar-nav">
                    <?php foreach ($superAdminLinks as $key => [$label, $path]): ?>
                        <li><a class="sidebar-link" href="<?= e(url($path)) ?>"<?= nav_current($key, $adminNav) ?>><?= e($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>

        <div class="sidebar-foot">
            <a href="<?= e(url('index.php')) ?>">View public site</a>
        </div>
    </aside>
    <div class="admin-overlay" hidden></div>

    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-sm sidebar-toggle" type="button" aria-expanded="false" aria-controls="admin-sidebar">
                <span class="nav-toggle-bars" aria-hidden="true"></span>
                <span>Menu</span>
            </button>
            <h1 class="admin-topbar-title"><?= e($pageTitle) ?></h1>
            <div class="admin-topbar-user">
                <?php if ($adminName !== ''): ?>
                    <span class="who">Signed in as <strong><?= e($adminName) ?></strong></span>
                <?php endif; ?>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <form class="inline-form" method="post" action="<?= e(url('admin/logout.php')) ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm" type="submit">Log out</button>
                    </form>
                <?php endif; ?>
            </div>
        </header>

        <main id="main" class="admin-content">
            <?php require APP_ROOT . '/includes/flash.php'; ?>
