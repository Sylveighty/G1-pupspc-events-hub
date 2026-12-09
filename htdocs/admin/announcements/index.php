<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_admin();

const ANNOUNCEMENTS_PER_PAGE = 20;

[$scope, $params] = admin_announcement_scope();

$stmt = db()->prepare("SELECT COUNT(*) FROM announcements a WHERE $scope");
$stmt->execute($params);
$pager = paginate((int) $stmt->fetchColumn(), ANNOUNCEMENTS_PER_PAGE);

$stmt = db()->prepare(
    "SELECT a.id, a.organization_id, a.title, a.is_visible, a.created_at, o.acronym, u.full_name AS author
     FROM announcements a
     LEFT JOIN organizations o ON o.id = a.organization_id
     LEFT JOIN users u ON u.id = a.created_by
     WHERE $scope
     ORDER BY a.created_at DESC, a.id DESC
     LIMIT " . ANNOUNCEMENTS_PER_PAGE . ' OFFSET ' . (int) $pager['offset']
);
$stmt->execute($params);
$announcements = $stmt->fetchAll();
$canPost = admin_org_ids() === null || (bool) event_org_options();

$pageTitle = 'Announcements';
$adminNav = 'announcements';
require __DIR__ . '/../../includes/admin_header.php';
?>

<div class="cluster">
    <p class="muted">Short notices shown on the home page and on the organization's profile page.</p>
    <?php if ($canPost): ?>
        <a class="btn btn-primary" href="<?= e(url('admin/announcements/create.php')) ?>">New announcement</a>
    <?php endif; ?>
</div>

<?php if (!$announcements): ?>
    <div class="empty-state">
        <h2>No announcements yet</h2>
        <?php if ($canPost): ?>
            <p>Post one to let students know about schedule changes, reminders or news.</p>
        <?php else: ?>
            <p>Your account is not assigned to an organization yet. Ask a super admin to assign you.</p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="muted"><?= e(pagination_summary($pager, 'announcements')) ?></p>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Title</th>
                    <th scope="col">Posted for</th>
                    <th scope="col">Status</th>
                    <th scope="col">Posted</th>
                    <th scope="col" class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($announcements as $a): ?>
                    <tr>
                        <td><?= e($a['title']) ?><?php if ($a['author']): ?><br><span class="small muted">by <?= e($a['author']) ?></span><?php endif; ?></td>
                        <td><?= e($a['acronym'] ?? 'Everyone') ?></td>
                        <td>
                            <?php if ((int) $a['is_visible'] === 1): ?>
                                <span class="badge badge-published">Visible</span>
                            <?php else: ?>
                                <span class="badge badge-draft">Hidden</span>
                            <?php endif; ?>
                        </td>
                        <td class="nowrap"><?= e(format_datetime($a['created_at'])) ?></td>
                        <td class="actions">
                            <a class="btn btn-sm" href="<?= e(url('admin/announcements/edit.php?id=' . $a['id'])) ?>">Edit</a>
                            <form class="inline-form" method="post" action="<?= e(url('admin/announcements/delete.php')) ?>"
                                  data-confirm="Delete the announcement &quot;<?= e($a['title']) ?>&quot;?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($a['id']) ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($pager) ?>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
