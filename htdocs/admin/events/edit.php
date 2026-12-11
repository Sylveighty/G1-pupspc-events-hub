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
                     registration_deadline = ?, capacity = ?, requires_approval = ?, banner_path = ?, banner_card_path = ?, status = ?
                 WHERE id = ?'
            )->execute([
                $data['organization_id'], $data['title'], $data['description'], $data['category_id'], $data['venue_id'],
                $data['start_at'], $data['end_at'], $data['registration_deadline'], $data['capacity'],
                $data['requires_approval'], $data['banner_path'], $data['banner_card_path'], $data['status'], (int) $event['id'],
            ]);
        } catch (PDOException $ex) {
            delete_uploaded_file($data['new_banner']);
            delete_uploaded_file($data['new_banner_card']);
            throw $ex;
        }
        if ($event['banner_path'] !== $data['banner_path']) {
            delete_uploaded_file($event['banner_path']);
        }
        if ($event['banner_card_path'] !== $data['banner_card_path']) {
            delete_uploaded_file($event['banner_card_path']);
        }
        // A higher capacity (or re-publishing) can open slots for the waitlist.
        $promoted = promote_waitlist_now((int) $event['id']);
        flash('success', 'Event "' . $data['title'] . '" updated.' . event_saved_note($data, $orgOptions)
            . ($promoted > 0 ? ' ' . $promoted . ' ' . ($promoted === 1 ? 'person moved' : 'people moved') . ' up from the waitlist.' : ''));
        redirect('admin/events/index.php');
    }
}

$pageTitle = 'Edit event';
$adminNav = 'events';
require __DIR__ . '/../../includes/admin_header.php';
?>

<?php if ($event['review_note'] !== null && in_array($event['status'], ['draft', 'pending_review'], true)): ?>
    <div class="alert alert-warning" role="note">
        <strong><?= $event['status'] === 'draft' ? 'Returned by a super admin:' : 'Note from the last review:' ?></strong>
        <?= nl2br(e($event['review_note'])) ?>
        <?php if ($event['status'] === 'draft'): ?>
            <br>Make the changes, then set Status to Pending review to send it back.
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require APP_ROOT . '/includes/admin/event_fields.php'; ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
