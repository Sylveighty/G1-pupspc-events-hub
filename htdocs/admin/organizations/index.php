<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();

$orgs = db()->query(
    'SELECT o.id, o.acronym, o.full_name, o.slug, o.course_college, o.logo_path, o.is_active,
            COUNT(ev.id) AS event_count
     FROM organizations o LEFT JOIN events ev ON ev.organization_id = o.id
     GROUP BY o.id, o.acronym, o.full_name, o.slug, o.course_college, o.logo_path, o.is_active
     ORDER BY o.is_active DESC, o.acronym'
)->fetchAll();

$pageTitle = 'Organizations';
$adminNav = 'organizations';
require __DIR__ . '/../../includes/admin_header.php';
?>

<div class="page-actions">
    <p class="muted">Organizations that host events. Inactive ones are hidden from the public site.</p>
    <a class="btn btn-primary" href="<?= e(url('admin/organizations/create.php')) ?>">Add organization</a>
</div>

<section class="card">
    <?php if (!$orgs): ?>
        <div class="empty-state"><h3>No organizations yet</h3><p>Add the first organization to start creating events.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Organization</th>
                        <th scope="col">Course or college</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="num">Events</th>
                        <th scope="col" class="actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orgs as $org): ?>
                        <tr>
                            <td>
                                <div class="org-cell">
                                    <span class="brand-mark brand-mark-sm" aria-hidden="true">
                                        <?php if ($org['logo_path']): ?>
                                            <img src="<?= e(url($org['logo_path'])) ?>" alt="">
                                        <?php else: ?>
                                            <?= e(mb_substr($org['acronym'], 0, 1)) ?>
                                        <?php endif; ?>
                                    </span>
                                    <span><strong><?= e($org['acronym']) ?></strong><br><span class="small muted"><?= e($org['full_name']) ?></span></span>
                                </div>
                            </td>
                            <td><?= e($org['course_college'] ?? '') ?></td>
                            <td>
                                <?php if ((int) $org['is_active'] === 1): ?>
                                    <span class="badge badge-approved">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-cancelled">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="num"><?= e($org['event_count']) ?></td>
                            <td class="actions">
                                <a class="btn btn-sm" href="<?= e(url('admin/organizations/edit.php?id=' . $org['id'])) ?>">Edit</a>
                                <form class="inline-form" method="post" action="<?= e(url('admin/organizations/delete.php')) ?>"
                                      data-confirm="Delete <?= e($org['acronym']) ?>? This cannot be undone.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e($org['id']) ?>">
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

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
