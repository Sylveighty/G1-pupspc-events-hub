<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();
$errors = [];

// Add a venue.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    [$data, $errors] = venue_from_post(null);
    if (!$errors) {
        db()->prepare('INSERT INTO venues (name, location, max_capacity) VALUES (?, ?, ?)')
            ->execute([$data['name'], $data['location'] !== '' ? $data['location'] : null, $data['max_capacity']]);
        flash('success', 'Venue "' . $data['name'] . '" added.');
        redirect('admin/venues/index.php');
    }
}

$venues = db()->query(
    'SELECT v.id, v.name, v.location, v.max_capacity, COUNT(ev.id) AS event_count
     FROM venues v LEFT JOIN events ev ON ev.venue_id = v.id
     GROUP BY v.id, v.name, v.location, v.max_capacity
     ORDER BY v.name'
)->fetchAll();

$pageTitle = 'Venues';
$adminNav = 'venues';
require __DIR__ . '/../../includes/admin_header.php';
?>

<div class="grid grid-2 admin-split">
    <section class="card">
        <div class="card-header"><h2>All venues</h2></div>
        <?php if (!$venues): ?>
            <div class="empty-state"><h3>No venues yet</h3><p>Add the first one with the form.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Venue</th>
                            <th scope="col" class="num">Max capacity</th>
                            <th scope="col" class="num">Events</th>
                            <th scope="col" class="actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($venues as $venue): ?>
                            <tr>
                                <td>
                                    <?= e($venue['name']) ?>
                                    <?php if ($venue['location']): ?><br><span class="small muted"><?= e($venue['location']) ?></span><?php endif; ?>
                                </td>
                                <td class="num"><?= e(number_format((int) $venue['max_capacity'])) ?></td>
                                <td class="num"><?= e($venue['event_count']) ?></td>
                                <td class="actions">
                                    <a class="btn btn-sm" href="<?= e(url('admin/venues/edit.php?id=' . $venue['id'])) ?>">Edit</a>
                                    <form class="inline-form" method="post" action="<?= e(url('admin/venues/delete.php')) ?>"
                                          data-confirm="Delete the venue &quot;<?= e($venue['name']) ?>&quot;?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e($venue['id']) ?>">
                                        <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-header"><h2>Add a venue</h2></div>
        <div class="card-body">
            <?php $venue = null; require APP_ROOT . '/includes/admin/venue_fields.php'; ?>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
