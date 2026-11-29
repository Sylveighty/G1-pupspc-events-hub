<?php
require __DIR__ . '/../../includes/bootstrap.php';

$actor = require_super_admin();
$target = admin_user_from_request($_GET);
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    [$data, $errors] = user_from_post($target, $actor);
    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare(
            'UPDATE users SET full_name = ?, student_no = ?, email = ?, course_section = ?, role = ?, is_active = ? WHERE id = ?'
        )->execute([
            $data['full_name'], $data['student_no'], $data['email'], $data['course_section'],
            $data['role'], $data['is_active'], (int) $target['id'],
        ]);
        // Only org admins keep organization assignments.
        if ($data['role'] !== 'org_admin') {
            $pdo->prepare('DELETE FROM org_admins WHERE user_id = ?')->execute([(int) $target['id']]);
        }
        $pdo->commit();

        $note = $data['role'] === 'org_admin' && $target['role'] !== 'org_admin'
            ? ' Assign them to an organization on the Organizations page so they can manage its events.'
            : '';
        flash('success', 'Saved ' . $data['full_name'] . '.' . $note);
        redirect('admin/users/view.php?id=' . $target['id']);
    }
}

$isSelf = (int) $target['id'] === (int) $actor['id'];
$selectedRole = old('role', $target['role']);
$activeChecked = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? isset($_POST['is_active']) : (int) $target['is_active'] === 1;

$pageTitle = 'Edit ' . $target['full_name'];
$adminNav = 'users';
require __DIR__ . '/../../includes/admin_header.php';
?>

<p><a href="<?= e(url('admin/users/view.php?id=' . $target['id'])) ?>">&larr; Back to user</a></p>

<?php if ($errors): ?>
    <div class="alert alert-error" role="alert">Please fix the highlighted fields.</div>
<?php endif; ?>

<form class="form" method="post" action="<?= e(url('admin/users/edit.php?id=' . $target['id'])) ?>">
    <?= csrf_field() ?>
    <?php foreach (['full_name' => ['Full name', 'text', 100], 'email' => ['Email', 'email', 150], 'student_no' => ['Student number', 'text', 20], 'course_section' => ['Course and section', 'text', 50]] as $field => [$label, $type, $max]): ?>
        <div class="form-group">
            <label for="<?= e($field) ?>"><?= e($label) ?> <span class="required" aria-hidden="true">*</span></label>
            <input class="<?= e(input_class($errors, $field)) ?>" id="<?= e($field) ?>" name="<?= e($field) ?>" type="<?= e($type) ?>"
                   value="<?= e(old($field, $target[$field])) ?>" required maxlength="<?= e($max) ?>"<?= error_attrs($errors, $field) ?>>
            <?= field_error($errors, $field) ?>
        </div>
    <?php endforeach; ?>
    <div class="form-group">
        <label for="role">Role</label>
        <select class="<?= e(input_class($errors, 'role', 'select')) ?>" id="role" name="role"<?= $isSelf ? ' disabled' : '' ?><?= error_attrs($errors, 'role') ?>>
            <?php foreach (USER_ROLES as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= $value === $selectedRole ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($isSelf): ?>
            <input type="hidden" name="role" value="<?= e($target['role']) ?>">
            <p class="form-hint">You cannot change your own role.</p>
        <?php endif; ?>
        <?= field_error($errors, 'role') ?>
    </div>
    <div class="form-group">
        <?php if ($isSelf): ?>
            <input type="hidden" name="is_active" value="1">
            <p class="form-hint">Your account stays active. You cannot deactivate yourself.</p>
        <?php else: ?>
            <label class="check"><input type="checkbox" name="is_active" value="1"<?= $activeChecked ? ' checked' : '' ?><?= error_attrs($errors, 'is_active') ?>> Account active</label>
            <p class="form-hint">Deactivated users cannot log in and are signed out right away.</p>
        <?php endif; ?>
        <?= field_error($errors, 'is_active') ?>
    </div>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Save changes</button>
        <a class="btn" href="<?= e(url('admin/users/view.php?id=' . $target['id'])) ?>">Cancel</a>
    </div>
</form>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
