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

$signedInStudent = is_logged_in() ? current_user() : null;
?>
<!doctype html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e('Officer login | ' . APP_NAME) ?></title>
    <link rel="icon" href="<?= e(url('assets/img/favicon.ico')) ?>" sizes="16x16 32x32 48x48">
    <link rel="icon" type="image/png" href="<?= e(url('assets/img/favicon-32.png')) ?>" sizes="32x32">
    <link rel="apple-touch-icon" href="<?= e(url('assets/img/apple-touch-icon.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
    <script>document.documentElement.className = document.documentElement.className.replace('no-js', 'js');</script>
    <script src="<?= e(asset_url('assets/js/main.js')) ?>" defer></script>
</head>
<body class="admin"<?= body_data_attrs() ?>>
<main id="main" class="container auth">
  <div class="auth-card">
    <a href="<?= e(url('index.php')) ?>"><img class="auth-logo" src="<?= e(url('assets/img/logo.png')) ?>" alt="<?= e(APP_NAME) ?> home" width="551" height="594"></a>
    <h1>Officer login</h1>
    <p class="muted">For organization officers and site administrators only.</p>

    <?php require APP_ROOT . '/includes/flash.php'; ?>

    <?php if ($signedInStudent): ?>
        <div class="alert alert-info">
            You are logged in as <?= e($signedInStudent['full_name']) ?>, which is not an admin account. Logging in here will switch accounts.
        </div>
    <?php endif; ?>

    <?php if ($formError !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($formError) ?></div>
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
        <button class="btn btn-primary" type="submit">Sign in to the officer panel</button>
    </form>
    <p class="small muted auth-hint">Forgot your password? Ask a site administrator to reset it from the Users page.</p>
    <p class="auth-alt">Students sign in on the <a href="<?= e(url('login.php')) ?>">main site</a>.</p>
  </div>
</main>
</body>
</html>
