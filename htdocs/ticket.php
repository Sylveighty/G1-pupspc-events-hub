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
    flash('info', $ticket['status'] === 'pending'
        ? 'Your ticket for "' . $ticket['title'] . '" appears once an officer approves your registration.'
        : 'There is no ticket for "' . $ticket['title'] . '" because the registration or event is not active.');
    redirect('my-registrations.php');
}

$start = strtotime($ticket['start_at']);
$end = strtotime($ticket['end_at']);

$pageTitle = 'Ticket';
$activeNav = 'my-registrations';
require __DIR__ . '/includes/header.php';
?>

<section class="section-tight">
    <div class="container">
        <p class="no-print"><a href="<?= e(url('my-registrations.php')) ?>">&larr; My Registrations</a></p>

        <article class="card ticket" aria-labelledby="ticket-title">
            <header class="ticket-head">
                <span class="eyebrow"><?= e($ticket['acronym']) ?> event ticket</span>
                <h1 id="ticket-title"><?= e($ticket['title']) ?></h1>
                <p><?= e($ticket['org_name']) ?></p>
            </header>

            <div class="ticket-body">
                <div class="ticket-qr">
                    <div class="qr-box" data-qr="<?= e($ticket['ticket_code']) ?>" role="img" aria-label="QR code for ticket <?= e($ticket['ticket_code']) ?>"></div>
                    <p class="ticket-code" aria-label="Ticket code"><?= e(implode(' ', str_split($ticket['ticket_code'], 4))) ?></p>
                    <noscript><p class="small muted">Turn on JavaScript to show the QR code. Officers can also type the code above.</p></noscript>
                </div>

                <dl class="ticket-details">
                    <div><dt>Attendee</dt><dd><?= e($user['full_name']) ?></dd></div>
                    <div><dt>Student number</dt><dd><?= e($user['student_no']) ?></dd></div>
                    <div><dt>Course and section</dt><dd><?= e($user['course_section']) ?></dd></div>
                    <div><dt>Date</dt><dd><?= e(date('l, F j, Y', $start)) ?></dd></div>
                    <div><dt>Time</dt><dd><?= e(date('g:i A', $start)) ?> to <?= e(date('g:i A', $end)) ?></dd></div>
                    <div><dt>Venue</dt><dd><?= e($ticket['venue']) ?><?php if ($ticket['venue_location']): ?><br><span class="small muted"><?= e($ticket['venue_location']) ?></span><?php endif; ?></dd></div>
                    <div><dt>Status</dt><dd>
                        <?php if ($ticket['checked_in_at']): ?>
                            <span class="badge badge-attended">Checked in <?= e(date('M j, g:i A', strtotime($ticket['checked_in_at']))) ?></span>
                        <?php else: ?>
                            <span class="badge badge-approved">Approved</span>
                        <?php endif; ?>
                    </dd></div>
                </dl>
            </div>

            <footer class="ticket-foot">
                <p class="small muted">Show this QR code at the entrance. Each ticket can be checked in once.</p>
                <button class="btn btn-primary no-print js-only" type="button" data-print>Print ticket</button>
            </footer>
        </article>
    </div>
</section>

<script src="<?= e(url('assets/vendor/qrcodejs/qrcode.min.js')) ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
