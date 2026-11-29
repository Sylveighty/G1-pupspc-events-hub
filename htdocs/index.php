<?php
require __DIR__ . '/includes/bootstrap.php';

$upcomingEvents = find_public_events(['when' => 'upcoming'], 8);
$showOrgBadge = active_org_count() > 1;

$pageTitle = '';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
$orgAcronym = $siteOrg['acronym'] ?? APP_NAME;
?>

<section>
    <?php if (!empty($siteOrg['logo_path'])): ?>
        <img class="org-logo" src="<?= e(url($siteOrg['logo_path'])) ?>" alt="<?= e($orgAcronym) ?> logo">
    <?php endif; ?>
    <h1>Find, join and attend <?= e($orgAcronym) ?> events</h1>
    <p><?= e(APP_TAGLINE) ?> Register online, get a QR ticket, check in at the door, and download your e-certificate after.</p>
    <p class="cluster">
        <a class="btn btn-primary" href="<?= e(url('events.php')) ?>">Browse events</a>
        <?php if (!$isLoggedIn): ?>
            <a class="btn" href="<?= e(url('register.php')) ?>">Create an account</a>
        <?php endif; ?>
    </p>
</section>

<section>
    <h2>Upcoming events</h2>
    <?php if ($upcomingEvents): ?>
        <ul class="event-list">
            <?php foreach ($upcomingEvents as $ev): ?>
                <?php require APP_ROOT . '/includes/event_card.php'; ?>
            <?php endforeach; ?>
        </ul>
        <p><a href="<?= e(url('events.php')) ?>">See all events</a></p>
    <?php else: ?>
        <div class="empty-state">
            <p>There are no upcoming events right now. New events are posted here as soon as officers publish them.</p>
        </div>
    <?php endif; ?>
</section>

<section>
    <h2>How it works</h2>
    <ol>
        <li>Create an account with your student number and school email.</li>
        <li>Register for an event. Some events need officer approval first.</li>
        <li>Show your QR ticket at the venue so officers can check you in.</li>
        <li>Download your certificate from My Registrations once it is issued.</li>
    </ol>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
