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

$pageTitle = 'Sign in';
$activeNav = 'login';
require __DIR__ . '/includes/header.php';
?>

<div class="container auth">
    <div class="auth-card">
        <h1>Welcome back</h1>
        <p class="muted">Use your student account to keep your events and tickets together.</p>

        <?php if ($formError !== ''): ?>
            <div class="alert alert-error" role="alert"><?= e($formError) ?></div>
        <?php endif; ?>

        <form class="form" method="post" action="<?= e(url('login.php')) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="identifier">School email or student number</label>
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
            <button class="btn btn-primary" type="submit">Sign in</button>
        </form>

        <p class="small muted auth-hint">Forgot your password? Ask a site administrator to reset it. You will get a temporary password to sign in with, which you can then change on your profile.</p>

        <p class="auth-alt">No account yet? <a href="<?= e(url('register.php')) ?>">Create one</a>. Officers sign in on the <a href="<?= e(url('admin/login.php')) ?>">officer login</a>.</p>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
