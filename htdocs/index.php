<?php
require __DIR__ . '/includes/bootstrap.php';

$upcomingEvents = find_public_events(['when' => 'upcoming'], 4);
$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$showOrgBadge = active_org_count() > 1;
$announcements = public_announcements(HOME_ANNOUNCEMENT_LIMIT);

$pageTitle = '';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
$orgAcronym = $siteOrg['acronym'] ?? APP_NAME;
?>

<section class="hero">
    <div class="container">
        <h1>Your campus<br>Your next experience</h1>
        <p class="lead">Make room for what is next. Find workshops, meet your community, and turn a campus event into something you take with you.</p>
        <a class="btn btn-primary" href="<?= e(url('events.php')) ?>">Find your next event</a>
    </div>
</section>

<section class="section-tight" aria-label="Featured">
    <div class="container">
        <div class="stage">
            <figure class="stage-art">
                <?php if ($upcomingEvents): ?>
                    <div class="stage-slides" data-rotate>
                        <?php foreach ($upcomingEvents as $i => $ev): ?>
                            <img<?= $i === 0 ? ' class="is-active"' : '' ?> src="<?= e(url(event_image($ev))) ?>"<?= event_image_fallback($ev) ?> alt="" width="1200" height="800">
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <img src="<?= e(url('assets/img/art-workshop.webp')) ?>" alt="" width="1200" height="800">
                <?php endif; ?>
                <?php if ($categories): ?>
                    <nav class="stage-card" aria-labelledby="stage-heading">
                        <h2 id="stage-heading">Find your people</h2>
                        <ul>
                            <?php foreach (array_slice($categories, 0, 5) as $c): ?>
                                <li><a href="<?= e(url('events.php?category=' . $c['id'])) ?>"><?= e($c['name']) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </figure>

            <?php if ($upcomingEvents): ?>
                <div class="poster-deck" data-rotate>
                    <?php foreach ($upcomingEvents as $i => $ev): ?>
                        <a class="poster<?= $i === 0 ? ' is-active' : '' ?>" href="<?= e(url('event.php?id=' . $ev['id'])) ?>">
                            <span class="poster-eyebrow"><?= e($ev['acronym']) ?> / <?= e($ev['category']) ?></span>
                            <span class="poster-title"><?= e($ev['title']) ?></span>
                            <span class="poster-when">
                                <?= e(date('j F', strtotime($ev['start_at']))) ?> &middot; <?= e(date('g:i A', strtotime($ev['start_at']))) ?>
                                <small><?= e($ev['venue']) ?></small>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="poster">
                    <span class="poster-eyebrow"><?= e($orgAcronym) ?></span>
                    <span class="poster-title">New events are on the way</span>
                    <span class="poster-when">Check back soon<small>Officers post events here as soon as they are published.</small></span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($announcements): ?>
    <section class="section-tight" aria-labelledby="announcements-heading">
        <div class="container">
            <h2 id="announcements-heading">Announcements</h2>
            <?php require APP_ROOT . '/includes/announcement_list.php'; ?>
        </div>
    </section>
<?php endif; ?>

<section class="section band">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Make your next move</h2>
                <p class="muted">A new skill, a fresh perspective, or the people who get you. Start here.</p>
            </div>
            <a class="btn btn-outline" href="<?= e(url('events.php')) ?>">Explore all events</a>
        </div>

        <?php if ($categories): ?>
            <ul class="chips" aria-label="Browse by category">
                <li><a class="chip is-active" href="<?= e(url('events.php')) ?>">All events</a></li>
                <?php foreach ($categories as $c): ?>
                    <li><a class="chip" href="<?= e(url('events.php?category=' . $c['id'])) ?>"><?= e($c['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($upcomingEvents): ?>
            <ul class="event-list">
                <?php foreach ($upcomingEvents as $ev): ?>
                    <?php require APP_ROOT . '/includes/event_card.php'; ?>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="empty-state">
                <h3>No upcoming events yet</h3>
                <p>New events are posted here as soon as officers publish them.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>Good experiences start<br>with a simple plan</h2>
        <ol class="steps">
            <li>
                <h3>Find your event</h3>
                <p>Explore workshops, seminars and competitions that match your interests.</p>
            </li>
            <li>
                <h3>Make it official</h3>
                <p>Create your student account and register. Some events need officer approval.</p>
            </li>
            <li>
                <h3>You are on the list</h3>
                <p>Open your QR ticket and show it at the venue for check-in.</p>
            </li>
            <li>
                <h3>Take it with you</h3>
                <p>Download your certificate after attendance and certificate issuance.</p>
            </li>
        </ol>
    </div>
</section>

<section class="section band-plum cta">
    <div class="container">
        <h2>More than an event<br>Something you take with you</h2>
        <p class="muted">Build a skill. Meet your people. Be part of what happens next.</p>
        <a class="btn btn-primary" href="<?= e(url($isLoggedIn ? 'events.php' : 'register.php')) ?>"><?= $isLoggedIn ? 'Find your next event' : 'Create your account' ?></a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
