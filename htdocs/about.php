<?php
require __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'About';
$activeNav = 'about';
require __DIR__ . '/includes/header.php';
$orgAcronym = $siteOrg['acronym'] ?? APP_NAME;
?>

<section class="page-head">
    <div class="container">
        <span class="eyebrow">About</span>
        <h1>About <?= e(APP_NAME) ?></h1>
        <p>One place to find student organization events, register for a slot, and keep your attendance and certificates on record.</p>
    </div>
</section>

<section class="section">
    <div class="container grid grid-2">
        <div class="prose">
            <h2>Why this site exists</h2>
            <p>Student organizations used to run events through scattered online forms, paper attendance sheets and certificates made by hand. That led to double sign-ups, overbooked rooms, lost attendance records and certificates that took weeks to release.</p>
            <p><?= e(APP_NAME) ?> replaces all of that with a single flow:</p>
            <ul>
                <li>Events show their real capacity, so a room is never overbooked.</li>
                <li>Each student can hold only one active registration per event.</li>
                <li>QR tickets make check-in fast and keep an accurate attendance record.</li>
                <li>E-certificates are generated from that record, so only people who attended receive one.</li>
            </ul>

            <h2>For officers</h2>
            <p>Officers manage events, approve registrations, scan tickets at the door and issue certificates from the admin panel. Everything is recorded in one database, so reports and participant lists are always up to date.</p>

            <h2>Your data</h2>
            <p>We only ask for what an event needs: your name, student number, email, and course and section. The site never sends email; all updates appear on your My Registrations page.</p>
        </div>

        <div class="stack">
            <?php if ($siteOrg): ?>
                <article class="card">
                    <div class="card-body">
                        <div class="hero-org">
                            <?php require APP_ROOT . '/includes/brand_mark.php'; ?>
                            <div>
                                <p class="hero-org-name"><?= e($siteOrg['acronym']) ?></p>
                                <p class="hero-org-sub"><?= e($siteOrg['full_name']) ?></p>
                            </div>
                        </div>
                        <?php if (!empty($siteOrg['description'])): ?>
                            <p><?= e($siteOrg['description']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($siteOrg['course_college'])): ?>
                            <p class="small muted">Program: <?= e($siteOrg['course_college']) ?></p>
                        <?php endif; ?>
                        <a class="btn btn-outline" href="<?= e(url('events.php')) ?>">See <?= e($orgAcronym) ?> events</a>
                    </div>
                </article>
            <?php endif; ?>

            <article class="card">
                <div class="card-header"><h2>How registration works</h2></div>
                <div class="card-body">
                    <ol class="steps steps-single">
                        <li>
                            <h3>Register</h3>
                            <p>Reserve a slot before the registration deadline.</p>
                        </li>
                        <li>
                            <h3>Wait for approval if needed</h3>
                            <p>Some events are first come, first served. Others are reviewed by officers. Your status shows as <span class="badge badge-pending">Pending</span> until then.</p>
                        </li>
                        <li>
                            <h3>Attend</h3>
                            <p>Show the QR code on your ticket at the venue.</p>
                        </li>
                        <li>
                            <h3>Get your certificate</h3>
                            <p>Download it from My Registrations once officers issue certificates.</p>
                        </li>
                    </ol>
                </div>
            </article>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
