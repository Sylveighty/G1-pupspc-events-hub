<?php
/** Registration counts line on admin/registrations.php. Expects $event and $counts. */
?>
    <p>
        <span class="badge badge-<?= e($event['status']) ?>"><?= e(EVENT_STATUSES[$event['status']]) ?></span>
        <?= e(format_datetime($event['start_at'])) ?>.
        Capacity <?= e($event['capacity']) ?>:
        <?= e($counts['approved']) ?> approved, <?= e($counts['pending']) ?> pending,
        <?= e($counts['checked_in']) ?> checked in<?= $counts['waitlisted'] > 0 ? ', ' . e($counts['waitlisted']) . ' on the waitlist' : '' ?>.
    </p>
