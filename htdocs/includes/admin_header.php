<?php
/**
 * Admin layout, top half. Set before including:
 *   $pageTitle  page heading and browser tab title
 *   $adminNav   'dashboard', 'events', 'approvals', 'registrations', 'checkin', 'certificates',
 *               'announcements', 'my-organization', 'organizations', 'categories', 'venues', 'users'
 *
 * The nav only decides which links to show. Each admin page must still call
 * its own guard (require_admin() / require_super_admin()).
 */
$pageTitle = $pageTitle ?? 'Admin';
$adminNav = $adminNav ?? '';
$siteOrg = default_org();
$adminRole = $_SESSION['user_role'] ?? '';
$roleLabel = $adminRole === 'super_admin' ? 'Super admin' : 'Org admin';
$adminLinks = [
    'dashboard'     => ['Dashboard', 'admin/index.php'],
    'events'        => ['Events', 'admin/events/index.php'],
    'approvals'     => ['Event approvals', 'admin/events/approvals.php'],
    'registrations' => ['Registrations', 'admin/registrations.php'],
    'checkin'       => ['Check in', 'admin/checkin.php'],
    'certificates'  => ['Certificates', 'admin/certificates.php'],
    'announcements' => ['Announcements', 'admin/announcements/index.php'],
];
if ($adminRole !== 'super_admin') {
    // Org admins submit events instead of approving them, and edit their own org's profile.
    unset($adminLinks['approvals']);
    $adminLinks['my-organization'] = ['My organization', 'admin/my-organization.php'];
}
$superLinks = $adminRole === 'super_admin' ? [
    'organizations' => ['Organizations', 'admin/organizations/index.php'],
    'categories'    => ['Categories', 'admin/categories/index.php'],
    'venues'        => ['Venues', 'admin/venues/index.php'],
    'users'         => ['Users', 'admin/users/index.php'],
] : [];
$pendingReviews = pending_review_count();
[$brandName, $brandSub] = brand_lines();
// Breadcrumb: the home org for super admins, the assigned orgs for org admins.
$crumbName = $siteOrg['acronym'] ?? APP_NAME;
$crumbOrgIds = admin_org_ids();
if ($crumbOrgIds) {
    $stmt = db()->prepare('SELECT acronym FROM organizations WHERE id IN (' . implode(',', array_fill(0, count($crumbOrgIds), '?')) . ') ORDER BY acronym');
    $stmt->execute($crumbOrgIds);
    $crumbName = implode(', ', $stmt->fetchAll(PDO::FETCH_COLUMN)) ?: $crumbName;
}
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($pageTitle . ' | Admin | ' . APP_NAME) ?></title>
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
<body class="admin"<?= body_data_attrs() ?>>
<a class="skip-link" href="#main">Skip to content</a>

<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar" data-nav-root>
        <div class="admin-sidebar-top">
            <a class="admin-brand" href="<?= e(url('admin/index.php')) ?>">
                <img src="<?= e(url(brand_logo($siteOrg))) ?>" alt="" width="40" height="40">
                <span><b><?= e($brandName) ?></b><small><?= e(trim($brandSub . ' / Admin', ' /')) ?></small></span>
            </a>
            <button class="btn btn-sm nav-toggle" type="button" aria-expanded="false" aria-controls="admin-nav" data-nav-toggle>Menu</button>
        </div>
        <p class="admin-role"><?= e($roleLabel) ?></p>

        <nav class="admin-nav" id="admin-nav" aria-label="Admin">
            <ul>
                <?php foreach ($adminLinks as $key => [$label, $path]): ?>
                    <li><a href="<?= e(url($path)) ?>"<?= nav_current($key, $adminNav) ?>><?= e($label) ?><?php
                        if ($key === 'approvals'): ?><span id="nav-approvals-count" data-live-region><?php require APP_ROOT . '/includes/admin/approvals_count.php'; ?></span><?php endif; ?></a></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($superLinks): ?>
                <p class="admin-nav-heading">Administration</p>
                <ul class="admin-nav-plain">
                    <?php foreach ($superLinks as $key => [$label, $path]): ?>
                        <li><a href="<?= e(url($path)) ?>"<?= nav_current($key, $adminNav) ?>><?= e($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </nav>

        <div class="admin-sidebar-foot">
            <?php if (isset($_SESSION['user_id'])): ?>
                <p>Signed in as <?= e($_SESSION['user_name'] ?? '') ?></p>
            <?php endif; ?>
            <p><a href="<?= e(url('index.php')) ?>">View public site</a></p>
            <?php require APP_ROOT . '/includes/theme_switch.php'; ?>
            <?php if (isset($_SESSION['user_id'])): ?>
                <form class="inline-form" method="post" action="<?= e(url('admin/logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button class="link-button" type="submit">Log out</button>
                </form>
            <?php endif; ?>
        </div>
    </aside>

    <main id="main" class="admin-main">
        <p class="admin-crumb"><?= e($crumbName) ?> / <?= e($roleLabel) ?></p>
        <h1><?= e($pageTitle) ?></h1>
        <?php require APP_ROOT . '/includes/flash.php'; ?>
