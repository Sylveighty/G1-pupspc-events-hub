<?php
require __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'About';
$activeNav = 'about';
require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <h1>About <?= e(APP_NAME) ?></h1>
        <p class="lead">One place to find student organization events, register for a slot, and keep your attendance and certificates on record.</p>
    </div>
</section>

<section class="page-body band">
    <div class="container">
        <div class="panel prose">
            <?php if (empty($siteOrg['logo_path'])): ?>
                <img class="about-logo" src="<?= e(url('assets/img/logo.png')) ?>" alt="<?= e(APP_NAME) ?> logo, <?= e(APP_CAMPUS) ?>" width="622" height="560">
            <?php else: ?>
                <img class="about-logo" src="<?= e(url($siteOrg['logo_path'])) ?>" alt="<?= e($siteOrg['acronym']) ?> logo">
            <?php endif; ?>

            <h2>Why this site exists</h2>
            <p>Student organizations used to run events through scattered online forms, paper attendance sheets and certificates made by hand. That led to double sign-ups, overbooked rooms, lost attendance records and certificates that took weeks to release.</p>
            <ul>
                <li>Events show their real capacity, so a room is never overbooked.</li>
                <li>Each student can hold only one active registration per event.</li>
                <li>QR tickets make check-in fast and keep an accurate attendance record.</li>
                <li>E-certificates are generated from that record, so only people who attended receive one.</li>
            </ul>

            <h2>For officers</h2>
            <p>Officers manage events, approve registrations, scan tickets at the door and issue certificates from the officer panel. Everything is recorded in one database, so participant lists are always up to date.</p>

            <h2>Your data</h2>
            <p>We only ask for what an event needs: your name, student number, email, and course and section. The site never sends email; all updates appear on your My registrations page.</p>

            <?php if ($siteOrg): ?>
                <h2><?= e($siteOrg['acronym']) ?></h2>
                <p><strong><?= e($siteOrg['full_name']) ?></strong><?= !empty($siteOrg['course_college']) ? ', ' . e($siteOrg['course_college']) : '' ?></p>
                <?php if (!empty($siteOrg['description'])): ?>
                    <p><?= e($siteOrg['description']) ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
