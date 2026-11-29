<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();

$stmt = db()->prepare(
    'SELECT r.id, r.status, r.checked_in_at, r.registered_at,
            ev.id AS event_id, ev.title, ev.start_at, ev.end_at, ev.status AS event_status,
            v.name AS venue, o.acronym
     FROM registrations r
     JOIN events ev ON ev.id = r.event_id
     JOIN venues v ON v.id = ev.venue_id
     JOIN organizations o ON o.id = ev.organization_id
     WHERE r.user_id = ?
     ORDER BY ev.start_at < NOW(), CASE WHEN ev.start_at >= NOW() THEN ev.start_at END ASC, ev.start_at DESC'
);
$stmt->execute([(int) $user['id']]);
$registrations = $stmt->fetchAll();

$statusLabels = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'];
$showOrgBadge = active_org_count() > 1;

$pageTitle = 'My Registrations';
$activeNav = 'my-registrations';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <span class="eyebrow">Your account</span>
        <h1>My Registrations</h1>
        <p>Your event registrations, their status and your tickets.</p>
    </div>
</section>

<section class="section-tight">
    <div class="container">
        <?php if (!$registrations): ?>
            <div class="empty-state">
                <h3>No registrations yet</h3>
                <p>When you register for an event, it will appear here with its status and ticket.</p>
                <a class="btn btn-primary" href="<?= e(url('events.php')) ?>">Browse events</a>
            </div>
        <?php else: ?>
            <ul class="reg-list">
                <?php foreach ($registrations as $reg):
                    $start = strtotime($reg['start_at']);
                    $isPast = $start <= time();
                    $canCancel = can_cancel_registration($reg);
                    $eventVisible = in_array($reg['event_status'], ['published', 'cancelled', 'completed'], true); ?>
                    <li class="card reg-item<?= $isPast ? ' is-past' : '' ?>">
                        <span class="date-chip">
                            <span><small><?= e(date('M', $start)) ?></small><b><?= e(date('j', $start)) ?></b></span>
                        </span>
                        <div class="reg-info">
                            <h2 class="reg-title">
                                <?php if ($eventVisible): ?>
                                    <a href="<?= e(url('event.php?id=' . $reg['event_id'])) ?>"><?= e($reg['title']) ?></a>
                                <?php else: ?>
                                    <?= e($reg['title']) ?>
                                <?php endif; ?>
                            </h2>
                            <p class="small muted">
                                <?php if ($showOrgBadge): ?><span class="badge badge-org"><?= e($reg['acronym']) ?></span><?php endif; ?>
                                <?= e(date('D, M j, Y, g:i A', $start)) ?> &middot; <?= e($reg['venue']) ?>
                            </p>
                            <div class="cluster">
                                <?php if ($reg['checked_in_at']): ?>
                                    <span class="badge badge-attended">Attended</span>
                                <?php else: ?>
                                    <span class="badge badge-<?= e($reg['status']) ?>"><?= e($statusLabels[$reg['status']]) ?></span>
                                <?php endif; ?>
                                <?php if ($reg['event_status'] === 'cancelled'): ?>
                                    <span class="badge badge-cancelled">Event cancelled</span>
                                <?php endif; ?>
                                <span class="small muted">Registered <?= e(date('M j, Y', strtotime($reg['registered_at']))) ?></span>
                            </div>
                        </div>
                        <div class="reg-actions">
                            <?php if ($reg['status'] === 'approved' && $reg['event_status'] !== 'cancelled'): ?>
                                <a class="btn btn-sm btn-primary" href="<?= e(url('ticket.php?id=' . $reg['id'])) ?>">View ticket</a>
                            <?php endif; ?>
                            <?php if ($canCancel && $reg['event_status'] !== 'cancelled'): ?>
                                <form class="inline-form" method="post" action="<?= e(url('actions/cancel-registration.php')) ?>"
                                      data-confirm="Cancel your registration for &quot;<?= e($reg['title']) ?>&quot;? Your slot will be given up.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="registration_id" value="<?= e($reg['id']) ?>">
                                    <button class="btn btn-sm btn-ghost" type="submit">Cancel registration</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
