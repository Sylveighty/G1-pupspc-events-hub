<?php
require __DIR__ . '/../../includes/bootstrap.php';

$user = require_admin();
$event = null;
$errors = [];
$orgOptions = event_org_options();
$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$venues = db()->query('SELECT id, name, max_capacity FROM venues ORDER BY name')->fetchAll();

if ($orgOptions && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    [$data, $errors] = event_from_post(null, $orgOptions);
    if (!$errors) {
        try {
            db()->prepare(
                'INSERT INTO events (organization_id, title, description, category_id, venue_id, start_at, end_at,
                                     registration_deadline, capacity, requires_approval, banner_path, banner_card_path, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $data['organization_id'], $data['title'], $data['description'], $data['category_id'], $data['venue_id'],
                $data['start_at'], $data['end_at'], $data['registration_deadline'], $data['capacity'],
                $data['requires_approval'], $data['banner_path'], $data['banner_card_path'], $data['status'], (int) $user['id'],
            ]);
        } catch (PDOException $ex) {
            delete_uploaded_file($data['new_banner']);
            delete_uploaded_file($data['new_banner_card']);
            throw $ex;
        }
        flash('success', 'Event "' . $data['title'] . '" created.' . event_saved_note($data, $orgOptions));
        redirect('admin/events/index.php');
    }
}

$pageTitle = 'Create event';
$adminNav = 'events';
require __DIR__ . '/../../includes/admin_header.php';
?>

<?php if (!$orgOptions): ?>
    <div class="empty-state">
        <h3>No organization assigned</h3>
        <p>Your account is not assigned to any active organization yet, so you cannot create events. Ask a super admin to assign you.</p>
    </div>
<?php elseif (!$categories || !$venues): ?>
    <div class="empty-state">
        <h3>Categories and venues needed</h3>
        <p>Add at least one category and one venue before creating events.</p>
    </div>
<?php else: ?>
    <?php require APP_ROOT . '/includes/admin/event_fields.php'; ?>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
