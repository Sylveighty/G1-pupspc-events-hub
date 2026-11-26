<?php
/**
 * One event card. Expects $ev (a row from find_public_events()) and
 * $showOrgBadge (true when 2+ organizations are active).
 */
$cardSlots = slots_left($ev);
$cardStarted = strtotime($ev['start_at']) <= time();
?>
<article class="card event-card">
    <div class="event-card-media">
        <?php if ($ev['banner_path']): ?>
            <img src="<?= e(url($ev['banner_path'])) ?>" alt="" loading="lazy">
        <?php else: ?>
            <div class="banner-fallback"><span><?= e($ev['category']) ?></span></div>
        <?php endif; ?>
        <?php if ($showOrgBadge): ?>
            <span class="badge badge-solid"><?= e($ev['acronym']) ?></span>
        <?php endif; ?>
    </div>
    <div class="event-card-body">
        <h3 class="event-card-title">
            <a href="<?= e(url('event.php?id=' . $ev['id'])) ?>"><?= e($ev['title']) ?></a>
        </h3>
        <ul class="meta-list">
            <li><strong><?= e(date('D, M j, Y', strtotime($ev['start_at']))) ?></strong> at <?= e(date('g:i A', strtotime($ev['start_at']))) ?></li>
            <li><?= e($ev['venue']) ?></li>
            <li><?= e($ev['category']) ?></li>
        </ul>
        <div class="event-card-foot">
            <?php if ($cardStarted): ?>
                <span class="muted small">Event has ended</span>
            <?php elseif ($cardSlots === 0): ?>
                <span class="badge badge-full">FULL</span>
            <?php else: ?>
                <span class="slots<?= $cardSlots <= 5 ? ' slots-low' : '' ?>"><?= e($cardSlots) ?> of <?= e($ev['capacity']) ?> slots left</span>
            <?php endif; ?>
            <?php if (!$cardStarted && registration_closed($ev)): ?>
                <span class="badge badge-closed">Registration closed</span>
            <?php endif; ?>
        </div>
    </div>
</article>
