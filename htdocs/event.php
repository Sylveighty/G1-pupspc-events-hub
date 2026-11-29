<?php
require __DIR__ . '/includes/bootstrap.php';

$id = int_param($_GET, 'id');
$event = $id ? find_public_event($id) : null;
if (!$event) {
    abort(404, 'That event does not exist or is not available.');
}

// The signed-in user's registration for this event, if any.
$registration = null;
if (is_logged_in()) {
    $stmt = db()->prepare('SELECT id, status, checked_in_at FROM registrations WHERE event_id = ? AND user_id = ?');
    $stmt->execute([(int) $event['id'], (int) current_user()['id']]);
    $registration = $stmt->fetch() ?: null;
}
$hasActiveRegistration = $registration && in_array($registration['status'], ['pending', 'approved'], true);
$blockReason = registration_block_reason($event);
$slotsLeft = slots_left($event);
$start = strtotime($event['start_at']);
$end = strtotime($event['end_at']);
$sameDay = date('Y-m-d', $start) === date('Y-m-d', $end);

$statusLabels = ['pending' => 'Pending approval', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'];

$pageTitle = $event['title'];
$activeNav = 'events';
require __DIR__ . '/includes/header.php';
?>

<p><a href="<?= e(url('events.php')) ?>">&larr; All events</a></p>

<article>
    <p class="cluster">
        <a class="badge badge-org" href="<?= e(url('org.php?slug=' . $event['org_slug'])) ?>"><?= e($event['acronym']) ?></a>
        <?php if ($event['status'] !== 'published'): ?>
            <span class="badge badge-<?= e($event['status']) ?>"><?= e(ucfirst($event['status'])) ?></span>
        <?php endif; ?>
    </p>
    <h1><?= e($event['title']) ?></h1>
    <p>Organized by <a href="<?= e(url('org.php?slug=' . $event['org_slug'])) ?>"><?= e($event['org_name']) ?></a></p>

    <?php if ($event['banner_path']): ?>
        <img class="event-banner" src="<?= e(url($event['banner_path'])) ?>" alt="Banner for <?= e($event['title']) ?>">
    <?php endif; ?>

    <dl class="detail-list">
        <div>
            <dt>When</dt>
            <dd><?= e(date('l, F j, Y', $start)) ?>, <?= e(date('g:i A', $start)) ?> to <?= e($sameDay ? date('g:i A', $end) : date('M j, Y, g:i A', $end)) ?></dd>
        </div>
        <div>
            <dt>Where</dt>
            <dd><?= e($event['venue']) ?><?= $event['venue_location'] ? ', ' . e($event['venue_location']) : '' ?></dd>
        </div>
        <div><dt>Category</dt><dd><?= e($event['category']) ?></dd></div>
        <div><dt>Registration deadline</dt><dd><?= e(format_datetime($event['registration_deadline'])) ?></dd></div>
        <div>
            <dt>Slots</dt>
            <dd>
                <?php if ($slotsLeft === 0): ?>
                    <span class="badge badge-full">FULL</span> (<?= e($event['capacity']) ?> taken)
                <?php else: ?>
                    <?= e($slotsLeft) ?> of <?= e($event['capacity']) ?> left
                <?php endif; ?>
            </dd>
        </div>
    </dl>

    <section class="register-panel" aria-labelledby="register-heading">
        <?php if ($registration && ($hasActiveRegistration || $registration['checked_in_at'])): ?>
            <h2 id="register-heading">You are registered</h2>
            <p>
                <?php if ($registration['checked_in_at']): ?>
                    <span class="badge badge-attended">Attended</span>
                <?php else: ?>
                    <span class="badge badge-<?= e($registration['status']) ?>"><?= e($statusLabels[$registration['status']]) ?></span>
                <?php endif; ?>
            </p>
            <?php if ($registration['status'] === 'approved'): ?>
                <p><a class="btn btn-primary" href="<?= e(url('ticket.php?id=' . $registration['id'])) ?>">View ticket</a></p>
            <?php elseif ($registration['status'] === 'pending'): ?>
                <p class="muted">An officer will review your registration. Your ticket appears once it is approved.</p>
            <?php endif; ?>
            <p><a href="<?= e(url('my-registrations.php')) ?>">My Registrations</a></p>
        <?php else: ?>
            <h2 id="register-heading">Registration</h2>
            <?php if ($registration && $registration['status'] === 'rejected'): ?>
                <p class="muted">Your earlier registration for this event was not approved.</p>
            <?php elseif ($registration && $registration['status'] === 'cancelled'): ?>
                <p class="muted">You cancelled your earlier registration. You can register again while slots are open.</p>
            <?php endif; ?>

            <?php if ($blockReason !== null): ?>
                <p><button class="btn" type="button" disabled>Registration unavailable</button></p>
                <p><strong><?= e($blockReason) ?></strong></p>
            <?php elseif (!is_logged_in()): ?>
                <p><a class="btn btn-primary" href="<?= e(url('login.php?next=' . rawurlencode('event.php?id=' . $event['id']))) ?>">Log in to register</a></p>
                <p class="muted">No account yet? <a href="<?= e(url('register.php')) ?>">Create one</a>.</p>
            <?php else: ?>
                <form method="post" action="<?= e(url('actions/register-event.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="event_id" value="<?= e($event['id']) ?>">
                    <button class="btn btn-primary" type="submit">Register</button>
                </form>
                <?php if ((int) $event['requires_approval'] === 1): ?>
                    <p class="muted">An officer approves each registration before your ticket is issued.</p>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <h2>About this event</h2>
    <p><?= nl2br(e($event['description'])) ?></p>
</article>

<?php require __DIR__ . '/includes/footer.php'; ?>
