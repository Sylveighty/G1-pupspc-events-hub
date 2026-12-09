<?php
/**
 * List of announcements for the public pages.
 * Expects $announcements (from public_announcements()) and $showOrgBadge.
 */
?>
<ul class="announcement-list">
    <?php foreach ($announcements as $a): ?>
        <li class="announcement">
            <p class="announcement-meta">
                <?php if ($showOrgBadge): ?>
                    <span class="badge badge-org"><?= e($a['acronym'] ?? 'Everyone') ?></span>
                <?php endif; ?>
                <time datetime="<?= e(date('c', strtotime($a['created_at']))) ?>"><?= e(date('j F Y', strtotime($a['created_at']))) ?></time>
            </p>
            <h3><?= e($a['title']) ?></h3>
            <p><?= nl2br(e($a['body'])) ?></p>
        </li>
    <?php endforeach; ?>
</ul>
