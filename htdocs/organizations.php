<?php
require __DIR__ . '/includes/bootstrap.php';

// Hidden from the nav while only one org is active, but the page always works.
$orgs = active_organizations();

$pageTitle = 'Organizations';
$activeNav = 'organizations';
require __DIR__ . '/includes/header.php';
?>

<h1>Organizations</h1>
<p>The student organizations that host events on <?= e(APP_NAME) ?>.</p>

<?php if ($orgs): ?>
    <ul class="event-list">
        <?php foreach ($orgs as $o): ?>
            <li class="event-card">
                <?php if ($o['logo_path']): ?>
                    <img class="org-logo" src="<?= e(url($o['logo_path'])) ?>" alt="">
                <?php endif; ?>
                <h2><a href="<?= e(url('org.php?slug=' . $o['slug'])) ?>"><?= e($o['acronym']) ?></a></h2>
                <p><?= e($o['full_name']) ?></p>
                <p class="small muted">
                    <?= $o['course_college'] ? e($o['course_college']) . ' &middot; ' : '' ?>
                    <?= e($o['upcoming_count']) ?> upcoming event<?= (int) $o['upcoming_count'] === 1 ? '' : 's' ?>
                </p>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <div class="empty-state"><p>No organizations yet.</p></div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
