<?php
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();

const USERS_PER_PAGE = 20;

$q = mb_substr(query_string('q'), 0, 100);
$roleFilter = query_string('role');
$statusFilter = query_string('status');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(full_name LIKE ? OR email LIKE ? OR student_no LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like, $like);
}
if (isset(USER_ROLES[$roleFilter])) {
    $where[] = 'role = ?';
    $params[] = $roleFilter;
} else {
    $roleFilter = '';
}
if ($statusFilter === 'active' || $statusFilter === 'inactive') {
    $where[] = 'is_active = ?';
    $params[] = $statusFilter === 'active' ? 1 : 0;
} else {
    $statusFilter = '';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = db()->prepare("SELECT COUNT(*) FROM users $whereSql");
$stmt->execute($params);
$pager = paginate((int) $stmt->fetchColumn(), USERS_PER_PAGE);

$stmt = db()->prepare(
    "SELECT id, full_name, email, student_no, course_section, role, is_active, created_at
     FROM users $whereSql ORDER BY full_name, id
     LIMIT " . USERS_PER_PAGE . ' OFFSET ' . (int) $pager['offset']
);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Users';
$adminNav = 'users';
require __DIR__ . '/../../includes/admin_header.php';
?>

<form class="filter-bar" method="get" action="<?= e(url('admin/users/index.php')) ?>">
    <div class="form-group">
        <label for="q">Search</label>
        <input class="input" id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Name, email or student number" maxlength="100">
    </div>
    <div class="form-group">
        <label for="role">Role</label>
        <select class="select" id="role" name="role">
            <option value="">All roles</option>
            <?php foreach (USER_ROLES as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= $roleFilter === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="status">Account</label>
        <select class="select" id="status" name="status">
            <option value="">All</option>
            <option value="active"<?= $statusFilter === 'active' ? ' selected' : '' ?>>Active</option>
            <option value="inactive"<?= $statusFilter === 'inactive' ? ' selected' : '' ?>>Deactivated</option>
        </select>
    </div>
    <div><button class="btn btn-primary" type="submit">Filter</button></div>
</form>

<?php if (!$users): ?>
    <div class="empty-state"><h2>No users match</h2></div>
<?php else: ?>
    <p class="muted"><?= e(pagination_summary($pager, 'users')) ?></p>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Student number</th>
                    <th scope="col">Role</th>
                    <th scope="col">Account</th>
                    <th scope="col" class="actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><a href="<?= e(url('admin/users/view.php?id=' . $u['id'])) ?>"><?= e($u['full_name']) ?></a><br><span class="small muted"><?= e($u['course_section']) ?></span></td>
                        <td><?= e($u['email']) ?></td>
                        <td class="nowrap"><?= e($u['student_no']) ?></td>
                        <td><?= e(USER_ROLES[$u['role']]) ?></td>
                        <td><?= (int) $u['is_active'] === 1 ? 'Active' : '<span class="badge badge-cancelled">Deactivated</span>' ?></td>
                        <td class="actions">
                            <a class="btn btn-sm" href="<?= e(url('admin/users/view.php?id=' . $u['id'])) ?>">View</a>
                            <a class="btn btn-sm" href="<?= e(url('admin/users/edit.php?id=' . $u['id'])) ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_links($pager) ?>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
