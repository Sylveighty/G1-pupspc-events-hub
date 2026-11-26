<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();

    $current = post_raw('current_password');
    $new = post_raw('new_password');
    $confirm = post_raw('new_password_confirm');

    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([(int) $user['id']]);
    $hash = (string) $stmt->fetchColumn();

    if ($current === '') {
        $errors['current_password'] = 'Enter your current password.';
    } elseif (!password_verify($current, $hash)) {
        $errors['current_password'] = 'Your current password is incorrect.';
    }

    if ($problem = password_problem($new)) {
        $errors['new_password'] = $problem;
    } elseif ($current !== '' && hash_equals($current, $new)) {
        $errors['new_password'] = 'Choose a password different from your current one.';
    }

    if ($confirm === '') {
        $errors['new_password_confirm'] = 'Confirm your new password.';
    } elseif (!hash_equals($new, $confirm)) {
        $errors['new_password_confirm'] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), (int) $user['id']]);
        session_regenerate_id(true);
        flash('success', 'Your password has been changed.');
        redirect('profile.php');
    }
}

$pageTitle = 'Change password';
$activeNav = 'profile';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="card auth-card">
            <div class="card-body">
                <h1>Change password</h1>
                <p class="muted">Enter your current password, then choose a new one.</p>

                <form class="form" method="post" action="<?= e(url('change-password.php')) ?>">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="current_password">Current password <span class="required" aria-hidden="true">*</span></label>
                        <input class="<?= e(input_class($errors, 'current_password')) ?>" id="current_password" name="current_password" type="password"
                               autocomplete="current-password" required<?= error_attrs($errors, 'current_password') ?>>
                        <?= field_error($errors, 'current_password') ?>
                    </div>
                    <div class="form-group">
                        <label for="new_password">New password <span class="required" aria-hidden="true">*</span></label>
                        <input class="<?= e(input_class($errors, 'new_password')) ?>" id="new_password" name="new_password" type="password"
                               autocomplete="new-password" required minlength="8" maxlength="72"
                               aria-describedby="new_password-hint<?= isset($errors['new_password']) ? ' new_password-error' : '' ?>"<?= isset($errors['new_password']) ? ' aria-invalid="true"' : '' ?>>
                        <p class="form-hint" id="new_password-hint">At least 8 characters, with a letter and a number.</p>
                        <?= field_error($errors, 'new_password') ?>
                    </div>
                    <div class="form-group">
                        <label for="new_password_confirm">Confirm new password <span class="required" aria-hidden="true">*</span></label>
                        <input class="<?= e(input_class($errors, 'new_password_confirm')) ?>" id="new_password_confirm" name="new_password_confirm" type="password"
                               autocomplete="new-password" required<?= error_attrs($errors, 'new_password_confirm') ?>>
                        <?= field_error($errors, 'new_password_confirm') ?>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">Change password</button>
                        <a class="btn" href="<?= e(url('profile.php')) ?>">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
