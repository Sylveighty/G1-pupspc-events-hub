<?php
require __DIR__ . '/includes/bootstrap.php';

$pageTitle = '';
$activeNav = 'home';

$upcomingEvents = find_public_events(['when' => 'upcoming'], 8);

require __DIR__ . '/includes/header.php';
$orgAcronym = $siteOrg['acronym'] ?? APP_NAME;
$showOrgBadge = active_org_count() > 1;
?>

<section class="hero">
    <div class="container hero-grid">
        <div>
            <div class="hero-org">
                <?php require APP_ROOT . '/includes/brand_mark.php'; ?>
                <div>
                    <p class="hero-org-name"><?= e($orgAcronym) ?></p>
                    <?php if ($siteOrg): ?>
                        <p class="hero-org-sub">
                            <?= e($siteOrg['full_name']) ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
            <h1>Find, join and attend <?= e($orgAcronym) ?> events.</h1>
            <p class="hero-lead"><?= e(APP_TAGLINE) ?> Register online, get a QR ticket, check in at the door, and download your e-certificate after.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-lg" href="<?= e(url('events.php')) ?>">Browse events</a>
                <?php if ($isLoggedIn): ?>
                    <a class="btn btn-lg" href="<?= e(url('my-registrations.php')) ?>">My registrations</a>
                <?php else: ?>
                    <a class="btn btn-lg" href="<?= e(url('register.php')) ?>">Create an account</a>
                <?php endif; ?>
            </div>
        </div>

        <aside class="hero-panel" aria-labelledby="next-up-heading">
            <h2 id="next-up-heading">Coming up next</h2>
            <?php if ($upcomingEvents): ?>
                <ul class="next-list">
                    <?php foreach (array_slice($upcomingEvents, 0, 3) as $ev): ?>
                        <li>
                            <?php $start = strtotime($ev['start_at']); ?>
                            <span class="date-chip">
                                <span><small><?= e(date('M', $start)) ?></small><b><?= e(date('j', $start)) ?></b></span>
                            </span>
                            <span>
                                <a href="<?= e(url('event.php?id=' . $ev['id'])) ?>"><?= e($ev['title']) ?></a><br>
                                <span class="small muted"><?= e(date('D, g:i A', $start)) ?> &middot; <?= e($ev['venue']) ?></span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="muted small">No upcoming events yet. Check back soon.</p>
            <?php endif; ?>
        </aside>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Open for registration</span>
                <h2>Upcoming events</h2>
            </div>
            <a class="btn btn-outline" href="<?= e(url('events.php')) ?>">See all events</a>
        </div>

        <?php if ($upcomingEvents): ?>
            <div class="grid grid-4">
                <?php foreach ($upcomingEvents as $ev): ?>
                    <?php require APP_ROOT . '/includes/event_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>No events yet</h3>
                <p>There are no upcoming events right now. New events are posted here as soon as officers publish them.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section-tight">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">How it works</span>
                <h2>From sign-up to certificate</h2>
            </div>
        </div>
        <ol class="steps">
            <li>
                <h3>Create an account</h3>
                <p>Sign up once with your student number and school email.</p>
            </li>
            <li>
                <h3>Register for an event</h3>
                <p>Pick an event and reserve a slot. Some events need officer approval first.</p>
            </li>
            <li>
                <h3>Show your QR ticket</h3>
                <p>Officers scan your ticket at the venue to check you in.</p>
            </li>
            <li>
                <h3>Download your certificate</h3>
                <p>Once certificates are issued, get your PDF from My Registrations.</p>
            </li>
        </ol>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
