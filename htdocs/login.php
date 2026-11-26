<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

// "Log in to register" links pass ?next=event.php?id=5 so the user comes back afterwards.
$next = query_string('next');
if ($next !== '' && $next[0] !== '/' && is_safe_internal_path('/' . $next) && !str_starts_with($next, 'admin/')) {
    $_SESSION['_intended_url'] = $next;
}

$errors = [];
$formError = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();

    $result = attempt_login(post_string('identifier'), post_raw('password'), false);
    if (isset($result['user'])) {
        $user = $result['user'];
        login_user($user);
        flash('success', 'Welcome back, ' . $user['full_name'] . '.');
        $isAdminUser = in_array($user['role'], ADMIN_ROLES, true);
        redirect(take_intended_url($isAdminUser ? 'admin/index.php' : 'index.php', $isAdminUser));
    }
    $formError = $result['form_error'];
    $errors = $result['errors'];
}

$pageTitle = 'Log in';
$activeNav = 'login';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="card auth-card">
            <div class="card-body">
                <h1>Log in</h1>
                <p class="muted">Use the email or student number you registered with.</p>

                <?php if ($formError !== ''): ?>
                    <div class="alert alert-error" role="alert"><div class="alert-body"><?= e($formError) ?></div></div>
                <?php endif; ?>

                <form class="form" method="post" action="<?= e(url('login.php')) ?>">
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
                        <button class="btn btn-primary btn-block" type="submit">Log in</button>
                    </div>
                </form>

                <p class="auth-switch">No account yet? <a href="<?= e(url('register.php')) ?>">Create one</a></p>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
