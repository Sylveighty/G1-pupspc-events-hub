<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $result = admin_review_event(int_param($_POST, 'id') ?? 0, post_string('action'), post_string('note'));
    if (wants_json()) {
        // An event that is no longer waiting leaves the list (row null); the
        // nav badge comes back with the new count.
        $stmt = db()->prepare("SELECT status FROM events WHERE id = ?");
        $stmt->execute([int_param($_POST, 'id') ?? 0]);
        if ($stmt->fetchColumn() !== 'pending_review') {
            $result['row'] = null;
        }
        $result['regions'] = ['nav-approvals-count' => render_partial('includes/admin/approvals_count.php', [
            'pendingReviews' => pending_review_count(),
        ])];
        json_response($result, $result['ok'] ? 200 : 422);
    }
    flash($result['ok'] ? 'success' : 'error', $result['message']);
    redirect('admin/events/approvals.php');
}

[$scope, $params] = admin_event_scope();
$stmt = db()->prepare(
    "SELECT ev.id, ev.title, ev.start_at, ev.capacity, ev.requires_approval, ev.updated_at, ev.review_note,
            o.acronym, o.is_active AS org_active, c.name AS category, v.name AS venue,
            u.full_name AS submitted_by
     FROM events ev
     JOIN organizations o ON o.id = ev.organization_id
     JOIN categories c ON c.id = ev.category_id
     JOIN venues v ON v.id = ev.venue_id
     LEFT JOIN users u ON u.id = ev.created_by
     WHERE $scope AND ev.status = 'pending_review'
     ORDER BY ev.start_at, ev.id"
);
$stmt->execute($params);
$pending = $stmt->fetchAll();

$pageTitle = 'Event approvals';
$adminNav = 'approvals';
require __DIR__ . '/../../includes/admin_header.php';
?>

<p class="muted">
    Events saved as <strong>Pending review</strong> wait here and stay hidden from students.
    Approving publishes the event. Returning it sets it back to draft with a note telling the organization what to change.
</p>

<div id="results" data-live-region>
<?php if (!$pending): ?>
    <div class="empty-state">
        <h2>Nothing to review</h2>
        <p>No events are waiting for approval.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Event</th>
                    <th scope="col">Starts</th>
                    <th scope="col">Venue</th>
                    <th scope="col">Submitted by</th>
                    <th scope="col" class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pending as $ev): ?>
                    <tr data-row-id="<?= e($ev['id']) ?>">
                        <td>
                            <strong><?= e($ev['title']) ?></strong><br>
                            <span class="badge badge-org"><?= e($ev['acronym']) ?></span>
                            <span class="small muted"><?= e($ev['category']) ?> &middot; capacity <?= e($ev['capacity']) ?></span>
                            <?php if ((int) $ev['org_active'] !== 1): ?>
                                <br><span class="badge badge-cancelled">Org inactive: hidden even after approval</span>
                            <?php endif; ?>
                            <?php if ($ev['review_note'] !== null): ?>
                                <p class="review-note small"><strong>Returned before:</strong> <?= nl2br(e($ev['review_note'])) ?></p>
                            <?php endif; ?>
                        </td>
                        <td class="nowrap"><?= e(format_datetime($ev['start_at'])) ?></td>
                        <td><?= e($ev['venue']) ?></td>
                        <td><?= e($ev['submitted_by'] ?? 'Deleted user') ?><br><span class="small muted"><?= e(format_datetime($ev['updated_at'])) ?></span></td>
                        <td class="actions">
                            <a class="btn btn-sm" href="<?= e(url('admin/events/edit.php?id=' . $ev['id'])) ?>">View / edit</a>
                            <form class="inline-form" method="post" action="<?= e(url('admin/events/approvals.php')) ?>" data-ajax>
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($ev['id']) ?>">
                                <button class="btn btn-sm btn-primary" type="submit" name="action" value="approve">Approve and publish</button>
                            </form>
                            <details class="return-form">
                                <summary class="btn btn-sm">Return to draft</summary>
                                <form method="post" action="<?= e(url('admin/events/approvals.php')) ?>" data-ajax>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e($ev['id']) ?>">
                                    <label for="note-<?= e($ev['id']) ?>">What should the organization change?</label>
                                    <textarea class="textarea" id="note-<?= e($ev['id']) ?>" name="note" rows="3"
                                              required maxlength="<?= EVENT_REVIEW_NOTE_MAX ?>"></textarea>
                                    <button class="btn btn-sm" type="submit" name="action" value="return">Return with note</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
