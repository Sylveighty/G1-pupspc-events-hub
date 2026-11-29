<?php
require __DIR__ . '/includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    end_session();
    flash('success', 'You have been logged out.');
    redirect('index.php');
}

// Logging out changes state, so it only happens through the POST form below.
if (!is_logged_in()) {
    redirect('index.php');
}

$pageTitle = 'Log out';
require __DIR__ . '/includes/header.php';
?>

<h1>Log out</h1>
<p>You are logged in as <strong><?= e(current_user()['full_name']) ?></strong>. Log out of this device?</p>
<form method="post" action="<?= e(url('logout.php')) ?>">
    <?= csrf_field() ?>
    <button class="btn btn-primary" type="submit">Log out</button>
    <a href="<?= e(url('index.php')) ?>">Stay logged in</a>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
