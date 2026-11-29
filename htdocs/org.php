<?php
require __DIR__ . '/includes/bootstrap.php';

const ORG_PAST_EVENTS_SHOWN = 6;

$slug = query_string('slug');
$org = null;
if (preg_match('/^[a-z0-9-]{1,50}$/', $slug)) {
    $stmt = db()->prepare(
        'SELECT id, acronym, full_name, slug, course_college, description, logo_path
         FROM organizations WHERE slug = ? AND is_active = 1'
    );
    $stmt->execute([$slug]);
    $org = $stmt->fetch() ?: null;
}
if (!$org) {
    abort(404, 'That organization does not exist or is not active.');
}

$upcoming = find_public_events(['org_id' => (int) $org['id'], 'when' => 'upcoming'], 50);
$past = find_public_events(['org_id' => (int) $org['id'], 'when' => 'past'], ORG_PAST_EVENTS_SHOWN);
$pastTotal = count_public_events(['org_id' => (int) $org['id'], 'when' => 'past']);
$showOrgBadge = false;

$pageTitle = $org['acronym'];
$activeNav = 'organizations';
require __DIR__ . '/includes/header.php';
?>

<section>
    <?php if ($org['logo_path']): ?>
        <img class="org-logo" src="<?= e(url($org['logo_path'])) ?>" alt="<?= e($org['acronym']) ?> logo">
    <?php endif; ?>
    <h1><?= e($org['acronym']) ?></h1>
    <p><strong><?= e($org['full_name']) ?></strong><?= $org['course_college'] ? ', ' . e($org['course_college']) : '' ?></p>
    <?php if ($org['description']): ?>
        <p><?= nl2br(e($org['description'])) ?></p>
    <?php endif; ?>
</section>

<section>
    <h2>Upcoming events</h2>
    <?php if ($upcoming): ?>
        <ul class="event-list">
            <?php foreach ($upcoming as $ev): ?>
                <?php require APP_ROOT . '/includes/event_card.php'; ?>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="empty-state"><p><?= e($org['acronym']) ?> has no upcoming events right now.</p></div>
    <?php endif; ?>
</section>

<section>
    <h2>Past events</h2>
    <?php if ($past): ?>
        <ul class="event-list">
            <?php foreach ($past as $ev): ?>
                <?php require APP_ROOT . '/includes/event_card.php'; ?>
            <?php endforeach; ?>
        </ul>
        <?php if ($pastTotal > count($past)): ?>
            <p><a href="<?= e(url('events.php?when=past' . (active_org_count() > 1 ? '&org=' . $org['id'] : ''))) ?>">See all past events</a></p>
        <?php endif; ?>
    <?php else: ?>
        <p class="muted">No past events yet.</p>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
