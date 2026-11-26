<?php
require __DIR__ . '/../includes/bootstrap.php';

if (is_admin()) {
    redirect('admin/index.php');
}

$errors = [];
$formError = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();

    $result = attempt_login(post_string('identifier'), post_raw('password'), true);
    if (isset($result['user'])) {
        $user = $result['user'];
        login_user($user);
        flash('success', 'Welcome back, ' . $user['full_name'] . '.');
        redirect(take_intended_url('admin/index.php', true));
    }
    $formError = $result['form_error'];
    $errors = $result['errors'];
}

$siteOrg = default_org();
$signedInStudent = is_logged_in() ? current_user() : null;
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e('Admin login | ' . APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <script>document.documentElement.className = document.documentElement.className.replace('no-js', 'js');</script>
    <script src="<?= e(url('assets/js/main.js')) ?>" defer></script>
</head>
<body class="admin-body">
<main id="main" class="admin-auth">
    <div class="auth-card">
        <a class="admin-auth-brand" href="<?= e(url('index.php')) ?>">
            <?php require APP_ROOT . '/includes/brand_mark.php'; ?>
            <span><?= e(APP_NAME) ?><small>Admin panel</small></span>
        </a>

        <?php require APP_ROOT . '/includes/flash.php'; ?>

        <div class="card">
            <div class="card-body">
                <h1>Admin login</h1>
                <p class="muted">For organization officers and site administrators only.</p>

                <?php if ($signedInStudent): ?>
                    <div class="alert alert-info"><div class="alert-body">
                        You are logged in as <?= e($signedInStudent['full_name']) ?>, which is not an admin account.
                        Logging in here will switch accounts.
                    </div></div>
                <?php endif; ?>

                <?php if ($formError !== ''): ?>
                    <div class="alert alert-error" role="alert"><div class="alert-body"><?= e($formError) ?></div></div>
                <?php endif; ?>

                <form class="form" method="post" action="<?= e(url('admin/login.php')) ?>">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="identifier">Email or student number</label>
                        <input class="<?= e(input_class($errors, 'identifier')) ?>" id="identifier" name="identifier" type="text"
                               value="<?= e(old('identifier')) ?>" autocomplete="username" required maxlength="150" autofocus<?= error_attrs($errors, 'identifier') ?>>
                        <?= field_error($errors, 'identifier') ?>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input class="<?= e(input_class($errors, 'password')) ?>" id="password" name="password" type="password"
                               autocomplete="current-password" required<?= error_attrs($errors, 'password') ?>>
                        <?= field_error($errors, 'password') ?>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary btn-block" type="submit">Log in to admin panel</button>
                    </div>
                </form>
            </div>
        </div>

        <p class="auth-switch"><a href="<?= e(url('index.php')) ?>">Back to the public site</a></p>
    </div>
</main>
</body>
</html>
