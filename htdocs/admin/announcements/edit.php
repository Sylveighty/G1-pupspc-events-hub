<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();
$announcement = admin_announcement_from_request($_GET);
$errors = [];
$orgOptions = event_org_options($announcement['organization_id'] !== null ? (int) $announcement['organization_id'] : null);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    [$data, $errors] = announcement_from_post($orgOptions);
    if (!$errors) {
        db()->prepare(
            'UPDATE announcements SET organization_id = ?, title = ?, body = ?, is_visible = ? WHERE id = ?'
        )->execute([$data['organization_id'], $data['title'], $data['body'], $data['is_visible'], (int) $announcement['id']]);
        flash('success', 'Announcement updated.');
        redirect('admin/announcements/index.php');
    }
}

$pageTitle = 'Edit announcement';
$adminNav = 'announcements';
require __DIR__ . '/../../includes/admin_header.php';
?>

<?php require APP_ROOT . '/includes/admin/announcement_fields.php'; ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
