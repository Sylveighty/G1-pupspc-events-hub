<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();

$id = int_param($_GET, 'id') ?? 0;
$ticket = find_own_registration($id, (int) $user['id']);
if (!$ticket) {
    // Someone else's ticket is a 403; a made-up ID is a 404.
    if (registration_exists($id)) {
        abort(403, 'You can only view your own tickets.');
    }
    abort(404, 'That ticket does not exist.');
}
if ($ticket['status'] !== 'approved' || $ticket['event_status'] === 'cancelled') {
    flash('info', match ($ticket['status']) {
        'pending'    => 'Your ticket for "' . $ticket['title'] . '" appears once an officer approves your registration.',
        'waitlisted' => 'You are on the waitlist for "' . $ticket['title'] . '". Your ticket appears if a slot opens for you.',
        default      => 'There is no ticket for "' . $ticket['title'] . '" because the registration or event is not active.',
    });
    redirect('my-registrations.php');
}

$start = strtotime($ticket['start_at']);
$end = strtotime($ticket['end_at']);

$pageTitle = 'Ticket';
$activeNav = 'my-registrations';
require __DIR__ . '/includes/header.php';
?>

<div class="band-plum">
    <div class="container ticket-page">
        <div class="no-print">
            <h1>Your next experience<br>is confirmed</h1>
            <p class="lead">Open this ticket on your phone and show the QR code at the venue. You can find it again in My registrations.</p>
            <p class="cluster">
                <a class="btn" href="<?= e(url('my-registrations.php')) ?>">My registrations</a>
                <button class="btn btn-primary js-only" type="button" data-print>Print ticket</button>
                <?php if ($end > time()): ?>
                    <a class="btn" href="<?= e(url('event-calendar.php?id=' . $ticket['event_id'])) ?>" download>Add to calendar</a>
                <?php endif; ?>
            </p>
        </div>

        <article class="ticket" aria-labelledby="ticket-title">
            <?php if ($ticket['checked_in_at']): ?>
                <span class="badge badge-attended">Checked in <?= e(date('M j, g:i A', strtotime($ticket['checked_in_at']))) ?></span>
            <?php else: ?>
                <span class="badge badge-approved">Approved</span>
            <?php endif; ?>
            <h2 id="ticket-title"><?= e($ticket['title']) ?></h2>
            <p class="ticket-when">
                <?= e(date('j F Y', $start)) ?><br>
                <?= e(date('g:i A', $start)) ?> to <?= e(date('g:i A', $end)) ?><br>
                <?= e($ticket['venue']) ?><?= $ticket['venue_location'] ? ', ' . e($ticket['venue_location']) : '' ?>
            </p>

            <div class="qr-box" data-qr="<?= e($ticket['ticket_code']) ?>" role="img" aria-label="QR code for ticket <?= e($ticket['ticket_code']) ?>"></div>
            <p class="ticket-code"><?= e($ticket['ticket_code']) ?></p>
            <noscript><p class="small">Turn on JavaScript to show the QR code. Officers can also type the code above.</p></noscript>

            <p class="ticket-attendee">
                <?= e($user['full_name']) ?><br>
                <?= e($user['course_section']) ?> &middot; <?= e($user['student_no']) ?>
            </p>
            <p class="small muted"><?= e($ticket['acronym']) ?> &middot; <?= e($ticket['org_name']) ?>. Each ticket can be checked in once.</p>
        </article>
    </div>
</div>

<script src="<?= e(url('assets/vendor/qrcodejs/qrcode.min.js')) ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
