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
$hasActiveRegistration = $registration && in_array($registration['status'], ['pending', 'approved', 'waitlisted'], true);
$blockReason = registration_block_reason($event);
$canJoinWaitlist = $blockReason !== null && waitlist_open($event);
$waitlistPlace = $registration && $registration['status'] === 'waitlisted'
    ? waitlist_position((int) $event['id'], (int) $registration['id'])
    : 0;
$slotsLeft = slots_left($event);
$start = strtotime($event['start_at']);
$end = strtotime($event['end_at']);
$sameDay = date('Y-m-d', $start) === date('Y-m-d', $end);
$whenText = date('j F Y', $start) . ' · ' . date('g:i A', $start) . ' to ' . ($sameDay ? date('g:i A', $end) : date('j M Y, g:i A', $end));

$statusLabels = ['pending' => 'Awaiting approval', 'approved' => 'Approved', 'waitlisted' => 'Waitlisted', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'];
$viewer = current_user();

$pageTitle = $event['title'];
$activeNav = 'events';
require __DIR__ . '/includes/header.php';
?>

<article>
    <div class="container">
        <div class="event-hero">
            <div>
                <p><a class="btn btn-sm" href="<?= e(url('events.php')) ?>">Back to events</a></p>
                <span class="eyebrow"><?= e($event['category']) ?> &middot; <?= e($event['acronym']) ?></span>
                <h1><?= e($event['title']) ?></h1>
                <p class="cluster">
                    <?php if ($event['status'] === 'cancelled'): ?>
                        <span class="badge badge-cancelled">Event cancelled</span>
                    <?php elseif ($event['status'] === 'completed' || $start <= time()): ?>
                        <span class="badge badge-ended">Event has ended</span>
                    <?php elseif ($slotsLeft === 0): ?>
                        <span class="badge badge-full">FULL</span>
                    <?php elseif (registration_closed($event)): ?>
                        <span class="badge badge-closed">Registration closed</span>
                    <?php else: ?>
                        <span class="badge badge-open">Open registration</span>
                    <?php endif; ?>
                    <?php if ((int) $event['requires_approval'] === 1): ?>
                        <span class="badge badge-approval">Needs officer approval</span>
                    <?php endif; ?>
                </p>
                <p>Hosted by <a href="<?= e(url('org.php?slug=' . rawurlencode($event['org_slug']))) ?>"><?= e($event['org_name']) ?></a></p>
                <?php if ($event['status'] === 'published' && $end > time()): ?>
                    <p><a class="btn btn-sm btn-outline" href="<?= e(url('event-calendar.php?id=' . $event['id'])) ?>" download>Add to calendar</a></p>
                <?php endif; ?>
            </div>
            <div class="event-hero-art">
                <img src="<?= e(url(event_image($event))) ?>"<?= event_image_fallback($event) ?> alt="<?= $event['banner_path'] ? 'Banner for ' . e($event['title']) : '' ?>" width="1200" height="900">
            </div>
        </div>
    </div>

    <div class="section band">
        <div class="container event-body">
            <div>
                <h2>About this event</h2>
                <div class="event-description"><p><?= nl2br(e($event['description'])) ?></p></div>

                <div class="panel">
                    <dl class="detail-list">
                        <div><dt>When</dt><dd><?= e($whenText) ?></dd></div>
                        <div><dt>Where</dt><dd><?= e($event['venue']) ?></dd></div>
                        <?php if ($event['venue_location']): ?>
                            <div><dt>Location</dt><dd><?= e($event['venue_location']) ?></dd></div>
                        <?php endif; ?>
                        <div><dt>Category</dt><dd><?= e($event['category']) ?></dd></div>
                        <div><dt>Registration closes</dt><dd><?= e(date('j F Y \a\t g:i A', strtotime($event['registration_deadline']))) ?></dd></div>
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
                        <div><dt>Hosted by</dt><dd><a href="<?= e(url('org.php?slug=' . rawurlencode($event['org_slug']))) ?>"><?= e($event['acronym']) ?></a> &middot; <?= e($event['org_name']) ?></dd></div>
                    </dl>
                </div>
            </div>

            <aside class="register-panel" aria-labelledby="register-heading">
                <?php if ($registration && ($hasActiveRegistration || $registration['checked_in_at'])): ?>
                    <h2 id="register-heading"><?= $waitlistPlace > 0 ? 'You are on the waitlist' : 'You are on the list' ?></h2>
                    <p>
                        <?php if ($registration['checked_in_at']): ?>
                            <span class="badge badge-attended">Attended</span>
                        <?php else: ?>
                            <span class="badge badge-<?= e($registration['status']) ?>"><?= e($statusLabels[$registration['status']]) ?></span>
                        <?php endif; ?>
                    </p>
                    <?php if ($registration['status'] === 'approved'): ?>
                        <p><a class="btn btn-primary btn-block" href="<?= e(url('ticket.php?id=' . $registration['id'])) ?>">Open QR ticket</a></p>
                    <?php elseif ($registration['status'] === 'pending'): ?>
                        <p class="muted">An officer will review your registration. Your ticket unlocks after approval.</p>
                    <?php elseif ($waitlistPlace > 0): ?>
                        <p><strong>Number <?= e($waitlistPlace) ?> in line.</strong></p>
                        <p class="muted">If a slot opens before the event starts, the first person in line moves up automatically. Check My registrations for updates.</p>
                    <?php endif; ?>
                    <p class="small"><a href="<?= e(url('my-registrations.php')) ?>">Go to My registrations</a></p>
                <?php else: ?>
                    <h2 id="register-heading">Your next skill starts here</h2>
                    <?php if ($registration && $registration['status'] === 'rejected'): ?>
                        <p class="muted">Your earlier registration for this event was not approved.</p>
                    <?php elseif ($registration && $registration['status'] === 'cancelled'): ?>
                        <p class="muted">You cancelled your earlier registration. You can register again while slots are open.</p>
                    <?php endif; ?>
                    <p class="muted">Registration closes<br><span class="text-body"><?= e(date('j F Y \a\t g:i A', strtotime($event['registration_deadline']))) ?></span></p>

                    <?php if ($canJoinWaitlist && !is_logged_in()): ?>
                        <p><strong>This event is full.</strong> You can still join the waitlist.</p>
                        <p><a class="btn btn-primary btn-block" href="<?= e(url('login.php?next=' . rawurlencode('event.php?id=' . $event['id']))) ?>">Sign in to join the waitlist</a></p>
                    <?php elseif ($canJoinWaitlist): ?>
                        <p><strong>This event is full.</strong> Join the waitlist and you move up automatically if someone cancels before the event.</p>
                        <form method="post" action="<?= e(url('actions/register-event.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="event_id" value="<?= e($event['id']) ?>">
                            <input type="hidden" name="waitlist" value="1">
                            <button class="btn btn-primary" type="submit">Join the waitlist</button>
                        </form>
                    <?php elseif ($blockReason !== null): ?>
                        <p><button class="btn" type="button" disabled>Registration unavailable</button></p>
                        <p><strong><?= e($blockReason) ?></strong></p>
                    <?php elseif (!is_logged_in()): ?>
                        <p><a class="btn btn-primary btn-block" href="<?= e(url('login.php?next=' . rawurlencode('event.php?id=' . $event['id']))) ?>">Sign in to register</a></p>
                        <p class="small muted">Sign in with your student account to register. No account yet? <a href="<?= e(url('register.php')) ?>">Create one</a>.</p>
                    <?php else: ?>
                        <form method="post" action="<?= e(url('actions/register-event.php')) ?>" data-confirm-dialog="confirm-register">
                            <?= csrf_field() ?>
                            <input type="hidden" name="event_id" value="<?= e($event['id']) ?>">
                            <button class="btn btn-primary" type="submit">Register for this event</button>
                        </form>
                        <p class="small muted">
                            <?= (int) $event['requires_approval'] === 1
                                ? 'An officer approves each registration before your ticket is issued.'
                                : 'Your ticket appears in My registrations right after you register.' ?>
                        </p>

                        <dialog class="dialog" id="confirm-register" aria-labelledby="confirm-register-title">
                            <h2 id="confirm-register-title">Make it official</h2>
                            <h3><?= e($event['title']) ?></h3>
                            <p class="muted"><?= e(date('j F Y', $start)) ?> &middot; <?= e(date('g:i A', $start)) ?><br><?= e($event['venue']) ?></p>
                            <div class="dialog-attendee">
                                <strong><?= e($viewer['full_name']) ?></strong>
                                <?= e($viewer['course_section']) ?><br><?= e($viewer['email']) ?>
                            </div>
                            <p class="muted">Confirm this event to add your QR ticket to My registrations.</p>
                            <form method="post" action="<?= e(url('actions/register-event.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="event_id" value="<?= e($event['id']) ?>">
                                <button class="btn btn-primary" type="submit">Confirm registration</button>
                            </form>
                            <button class="btn" type="button" data-dialog-close>Go back</button>
                        </dialog>
                    <?php endif; ?>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</article>

<?php require __DIR__ . '/includes/footer.php'; ?>
