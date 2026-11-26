<?php
require __DIR__ . '/includes/bootstrap.php';

$pageTitle = '';
$activeNav = 'home';

// Stage 2: static sample cards. Stage 5 replaces this with the published events query.
$day = static fn (int $offset, string $time): int => strtotime(date('Y-m-d', strtotime("+{$offset} days")) . ' ' . $time);
$upcomingEvents = [
    ['id' => 3, 'title' => 'UI/UX Design Fundamentals', 'category' => 'Workshop', 'venue' => 'Computer Laboratory 1',
     'start' => $day(3, '13:00'), 'capacity' => 30, 'taken' => 2, 'closed' => true],
    ['id' => 1, 'title' => 'Intro to Web Development with PHP and MySQL', 'category' => 'Workshop', 'venue' => 'Computer Laboratory 1',
     'start' => $day(10, '13:00'), 'capacity' => 35, 'taken' => 2, 'closed' => false],
    ['id' => 2, 'title' => 'Cybersecurity Awareness Seminar', 'category' => 'Seminar', 'venue' => 'Audio-Visual Room',
     'start' => $day(14, '09:00'), 'capacity' => 5, 'taken' => 4, 'closed' => false],
    ['id' => 4, 'title' => 'Code for the Community Hackathon', 'category' => 'Competition', 'venue' => 'Multi-Purpose Hall',
     'start' => $day(21, '08:00'), 'capacity' => 60, 'taken' => 3, 'closed' => false],
];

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
                            <span class="date-chip">
                                <span><small><?= e(date('M', $ev['start'])) ?></small><b><?= e(date('j', $ev['start'])) ?></b></span>
                            </span>
                            <span>
                                <a href="<?= e(url('event.php?id=' . $ev['id'])) ?>"><?= e($ev['title']) ?></a><br>
                                <span class="small muted"><?= e(date('D, g:i A', $ev['start'])) ?> &middot; <?= e($ev['venue']) ?></span>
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
                <?php foreach ($upcomingEvents as $ev):
                    $slotsLeft = $ev['capacity'] - $ev['taken']; ?>
                    <article class="card event-card">
                        <div class="event-card-media">
                            <div class="banner-fallback"><span><?= e($ev['category']) ?></span></div>
                            <?php if ($showOrgBadge): ?>
                                <span class="badge badge-solid"><?= e($orgAcronym) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="event-card-body">
                            <h3 class="event-card-title">
                                <a href="<?= e(url('event.php?id=' . $ev['id'])) ?>"><?= e($ev['title']) ?></a>
                            </h3>
                            <ul class="meta-list">
                                <li><strong><?= e(date('D, M j, Y', $ev['start'])) ?></strong> at <?= e(date('g:i A', $ev['start'])) ?></li>
                                <li><?= e($ev['venue']) ?></li>
                                <li><?= e($ev['category']) ?></li>
                            </ul>
                            <div class="event-card-foot">
                                <?php if ($slotsLeft <= 0): ?>
                                    <span class="badge badge-full">FULL</span>
                                <?php else: ?>
                                    <span class="slots<?= $slotsLeft <= 5 ? ' slots-low' : '' ?>"><?= e($slotsLeft) ?> of <?= e($ev['capacity']) ?> slots left</span>
                                <?php endif; ?>
                                <?php if ($ev['closed']): ?>
                                    <span class="badge badge-closed">Registration closed</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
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
