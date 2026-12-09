<?php
require __DIR__ . '/../../includes/bootstrap.php';

$user = require_admin();
$announcement = null;
$errors = [];
$orgOptions = event_org_options();
$canPost = admin_org_ids() === null || (bool) $orgOptions;

if ($canPost && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    [$data, $errors] = announcement_from_post($orgOptions);
    if (!$errors) {
        db()->prepare(
            'INSERT INTO announcements (organization_id, title, body, is_visible, created_by) VALUES (?, ?, ?, ?, ?)'
        )->execute([$data['organization_id'], $data['title'], $data['body'], $data['is_visible'], (int) $user['id']]);
        flash('success', 'Announcement "' . $data['title'] . '" posted.');
        redirect('admin/announcements/index.php');
    }
}

$pageTitle = 'New announcement';
$adminNav = 'announcements';
require __DIR__ . '/../../includes/admin_header.php';
?>

<?php if (!$canPost): ?>
    <div class="empty-state">
        <h2>No organization assigned</h2>
        <p>Your account is not assigned to any organization yet, so you cannot post announcements. Ask a super admin to assign you.</p>
    </div>
<?php else: ?>
    <?php require APP_ROOT . '/includes/admin/announcement_fields.php'; ?>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
