<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();

$stmt = db()->prepare('SELECT * FROM events WHERE id = ?');
$stmt->execute([int_param($_GET, 'id') ?? 0]);
$event = $stmt->fetch();
if (!$event) {
    abort(404, 'That event does not exist.');
}
if (!can_manage_org((int) $event['organization_id'])) {
    abort(403, 'You can only manage events of your own organization.');
}

$errors = [];
$orgOptions = event_org_options((int) $event['organization_id']);
$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$venues = db()->query('SELECT id, name, max_capacity FROM venues ORDER BY name')->fetchAll();
$activeRegistrations = active_registration_count((int) $event['id']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    [$data, $errors] = event_from_post($event, $orgOptions);
    if (!$errors) {
        try {
            db()->prepare(
                'UPDATE events
                 SET organization_id = ?, title = ?, description = ?, category_id = ?, venue_id = ?, start_at = ?, end_at = ?,
                     registration_deadline = ?, capacity = ?, requires_approval = ?, banner_path = ?, status = ?
                 WHERE id = ?'
            )->execute([
                $data['organization_id'], $data['title'], $data['description'], $data['category_id'], $data['venue_id'],
                $data['start_at'], $data['end_at'], $data['registration_deadline'], $data['capacity'],
                $data['requires_approval'], $data['banner_path'], $data['status'], (int) $event['id'],
            ]);
        } catch (PDOException $ex) {
            delete_uploaded_file($data['new_banner']);
            throw $ex;
        }
        if ($event['banner_path'] !== $data['banner_path']) {
            delete_uploaded_file($event['banner_path']);
        }
        flash('success', 'Event "' . $data['title'] . '" updated.');
        redirect('admin/events/index.php');
    }
}

$pageTitle = 'Edit event';
$adminNav = 'events';
require __DIR__ . '/../../includes/admin_header.php';
?>

<section class="card admin-form-card">
    <div class="card-body">
        <?php require APP_ROOT . '/includes/admin/event_fields.php'; ?>
    </div>
</section>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
