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

<section class="auth-section">
    <div class="container">
        <div class="card auth-card">
            <div class="card-body">
                <h1>Log out</h1>
                <p class="muted">You are logged in as <strong><?= e(current_user()['full_name']) ?></strong>. Log out of this device?</p>
                <form method="post" action="<?= e(url('logout.php')) ?>">
                    <?= csrf_field() ?>
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">Log out</button>
                        <a class="btn" href="<?= e(url('index.php')) ?>">Stay logged in</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
