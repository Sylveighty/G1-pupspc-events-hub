<?php
/**
 * One event in an <ul class="event-list">. Expects $ev (a row from
 * find_public_events()) and $showOrgBadge (true when 2+ organizations are active).
 */
$cardSlots = slots_left($ev);
$cardEnded = strtotime($ev['start_at']) <= time();
?>
<li class="event-card">
    <?php if ($ev['banner_path']): ?>
        <img src="<?= e(url($ev['banner_path'])) ?>" alt="" loading="lazy">
    <?php endif; ?>
    <?php if ($showOrgBadge): ?>
        <span class="badge badge-org"><?= e($ev['acronym']) ?></span>
    <?php endif; ?>
    <h3><a href="<?= e(url('event.php?id=' . $ev['id'])) ?>"><?= e($ev['title']) ?></a></h3>
    <ul>
        <li><?= e(date('D, M j, Y, g:i A', strtotime($ev['start_at']))) ?></li>
        <li><?= e($ev['venue']) ?></li>
        <li><?= e($ev['category']) ?></li>
    </ul>
    <p>
        <?php if ($cardEnded): ?>
            <span class="muted">Event has ended</span>
        <?php elseif ($cardSlots === 0): ?>
            <span class="badge badge-full">FULL</span>
        <?php else: ?>
            <?= e($cardSlots) ?> of <?= e($ev['capacity']) ?> slots left
        <?php endif; ?>
        <?php if (!$cardEnded && registration_closed($ev)): ?>
            <span class="badge badge-closed">Registration closed</span>
        <?php endif; ?>
    </p>
</li>
