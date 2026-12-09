<?php
/**
 * Stage 1 check page: confirms the database connection, the seeded tables and
 * the helpers. Only works when APP_ENV is 'development'. Delete before deploying.
 */
require __DIR__ . '/includes/bootstrap.php';

if (APP_ENV !== 'development') {
    http_response_code(404);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    remember_input($_POST);
    flash('success', 'CSRF token accepted. Flash message survived the redirect.');
    redirect('test-db.php');
}

$counts = db()->query(
    "SELECT 'organizations' AS tbl, COUNT(*) AS n FROM organizations
     UNION ALL SELECT 'users', COUNT(*) FROM users
     UNION ALL SELECT 'org_admins', COUNT(*) FROM org_admins
     UNION ALL SELECT 'categories', COUNT(*) FROM categories
     UNION ALL SELECT 'venues', COUNT(*) FROM venues
     UNION ALL SELECT 'events', COUNT(*) FROM events
     UNION ALL SELECT 'registrations', COUNT(*) FROM registrations
     UNION ALL SELECT 'certificates', COUNT(*) FROM certificates
     UNION ALL SELECT 'announcements', COUNT(*) FROM announcements
     UNION ALL SELECT 'login_throttle', COUNT(*) FROM login_throttle"
)->fetchAll();

$server = db()->query('SELECT VERSION() AS version, NOW() AS now')->fetch();

$demoAccounts = [
    'admin@explicit.test'      => 'Admin@12345',
    'arms.admin@explicit.test' => 'OrgAdmin@12345',
    'student1@explicit.test'   => 'Student@12345',
    'student2@explicit.test'   => 'Student@12345',
];
$stmt = db()->prepare('SELECT role, password_hash FROM users WHERE email = ?');
$passwordChecks = [];
foreach ($demoAccounts as $email => $password) {
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    $passwordChecks[] = [
        'email' => $email,
        'role'  => $row['role'] ?? 'missing',
        'ok'    => $row !== false && password_verify($password, $row['password_hash']),
    ];
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stage 1 check | <?= e(APP_NAME) ?></title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 1.5rem; }
        th, td { border: 1px solid #ccc; padding: .4rem .6rem; text-align: left; }
        .ok { color: #116329; font-weight: 600; }
        .bad { color: #b42318; font-weight: 600; }
        .flash { padding: .6rem .8rem; background: #e6f4ea; border: 1px solid #116329; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <h1><?= e(APP_NAME) ?>: Stage 1 check</h1>

    <?php foreach (flashes() as $f): ?>
        <div class="flash"><?= e($f['type']) ?>: <?= e($f['message']) ?></div>
    <?php endforeach; ?>

    <p class="ok">Connected to database <?= e(DB_NAME) ?> on <?= e(DB_HOST) ?>.</p>
    <p>Server version <?= e($server['version']) ?>, MySQL NOW() = <?= e($server['now']) ?>, PHP time = <?= e(date('Y-m-d H:i:s')) ?>, PHP <?= e(PHP_VERSION) ?>.</p>

    <h2>Row counts</h2>
    <table>
        <tr><th>Table</th><th>Rows</th></tr>
        <?php foreach ($counts as $c): ?>
            <tr><td><?= e($c['tbl']) ?></td><td><?= e($c['n']) ?></td></tr>
        <?php endforeach; ?>
    </table>

    <h2>Demo password hashes</h2>
    <table>
        <tr><th>Email</th><th>Role</th><th>password_verify</th></tr>
        <?php foreach ($passwordChecks as $p): ?>
            <tr>
                <td><?= e($p['email']) ?></td>
                <td><?= e($p['role']) ?></td>
                <td class="<?= $p['ok'] ? 'ok' : 'bad' ?>"><?= $p['ok'] ? 'OK' : 'FAILED' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2>Helpers</h2>
    <p>e() output: <code><?= e(e('<script>alert("x")</script>')) ?></code></p>
    <form method="post" action="<?= e(url('test-db.php')) ?>">
        <?= csrf_field() ?>
        <label for="note">Type anything (old() should keep it after submit)</label>
        <input id="note" name="note" value="<?= e(old('note')) ?>">
        <button type="submit">Test CSRF + flash + old()</button>
    </form>
</body>
</html>
