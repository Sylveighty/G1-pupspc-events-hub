<?php
/**
 * One event in an <ul class="event-list">. Expects $ev (a row from
 * find_public_events()) and $showOrgBadge (true when 2+ organizations are active).
 */
$cardSlots = slots_left($ev);
$cardStart = strtotime($ev['start_at']);
$cardEnded = $cardStart <= time();
$cardUrl = url('event.php?id=' . $ev['id']);
?>
<li class="event-card">
    <div class="event-media">
        <img src="<?= e(url(event_card_image($ev))) ?>"<?= event_image_fallback($ev) ?> alt="" loading="lazy" width="1200" height="525">
    </div>
    <div class="event-card-head">
        <span class="date-chip" aria-hidden="true"><b><?= e(date('d', $cardStart)) ?></b><small><?= e(date('M', $cardStart)) ?></small></span>
        <div>
            <span class="eyebrow"><?= e($ev['category']) ?><?= $showOrgBadge ? ' &middot; ' . e($ev['acronym']) : '' ?></span>
            <h3><a href="<?= e($cardUrl) ?>"><?= e($ev['title']) ?></a></h3>
        </div>
    </div>
    <ul class="event-meta">
        <li><?= e(date('D, M j, Y', $cardStart)) ?> &middot; <?= e(date('g:i A', $cardStart)) ?></li>
        <li><?= e($ev['venue']) ?></li>
        <?php if (!$cardEnded && $cardSlots > 0): ?>
            <li><?= e($cardSlots) ?> of <?= e($ev['capacity']) ?> slots left</li>
        <?php endif; ?>
    </ul>
    <div class="event-card-foot">
        <span class="cluster">
            <?php if ($cardEnded): ?>
                <span class="badge badge-ended">Event has ended</span>
            <?php elseif ($cardSlots === 0): ?>
                <span class="badge badge-full">FULL</span>
            <?php elseif (registration_closed($ev)): ?>
                <span class="badge badge-closed">Registration closed</span>
            <?php else: ?>
                <span class="badge badge-open">Open registration</span>
                <?php if ((int) $ev['requires_approval'] === 1): ?>
                    <span class="badge badge-approval">Needs approval</span>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (!$cardEnded && $cardSlots === 0 && registration_closed($ev)): ?>
                <span class="badge badge-closed">Registration closed</span>
            <?php endif; ?>
        </span>
        <a class="btn btn-sm" href="<?= e($cardUrl) ?>" aria-label="View event: <?= e($ev['title']) ?>">View event</a>
    </div>
</li>
