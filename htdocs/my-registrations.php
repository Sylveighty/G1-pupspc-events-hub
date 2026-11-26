<?php
require __DIR__ . '/includes/bootstrap.php';

require_login();

// Stage 3 only adds the login guard. The registration list is built in Stage 6.
$pageTitle = 'My Registrations';
$activeNav = 'my-registrations';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <h1>My Registrations</h1>
        <p>Your event registrations, tickets and certificates.</p>
    </div>
</section>

<section class="section-tight">
    <div class="container">
        <div class="empty-state">
            <h3>No registrations yet</h3>
            <p>When you register for an event, it will appear here with its status and ticket.</p>
            <a class="btn btn-primary" href="<?= e(url('events.php')) ?>">Browse events</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
