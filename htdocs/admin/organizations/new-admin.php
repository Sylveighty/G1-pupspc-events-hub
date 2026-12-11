<?php
// Super admins create an account for an officer who has not registered yet and make it
// an org admin of this organization. The temporary password is shown once on the
// user's page, the same way as a password reset (no email is sent).
require __DIR__ . '/../../includes/bootstrap.php';

require_super_admin();

$stmt = db()->prepare('SELECT id, acronym FROM organizations WHERE id = ?');
$stmt->execute([int_param($_GET, 'org') ?? 0]);
$org = $stmt->fetch();
if (!$org) {
    abort(404, 'That organization does not exist.');
}
$back = 'admin/organizations/edit.php?id=' . $org['id'] . '#org-admins';

$fields = [
    'full_name'      => ['Full name', 'text', 100],
    'email'          => ['Email', 'email', 150],
    'student_no'     => ['Student number', 'text', 20],
    'course_section' => ['Course and section', 'text', 50],
];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();

    $data = [
        'full_name'      => normalize_spaces(post_string('full_name')),
        'student_no'     => strtoupper(post_string('student_no')),
        'email'          => strtolower(post_string('email')),
        'course_section' => normalize_spaces(post_string('course_section')),
    ];
    if ($problem = full_name_problem($data['full_name'])) {
        $errors['full_name'] = $problem;
    }
    if ($problem = student_no_problem($data['student_no'])) {
        $errors['student_no'] = $problem === 'An account with this student number already exists.'
            ? $problem . ' Assign it on the organization page instead.' : $problem;
    }
    if ($problem = email_problem($data['email'])) {
        $errors['email'] = $problem === 'An account with this email already exists.'
            ? $problem . ' Assign it on the organization page instead.' : $problem;
    }
    if ($problem = course_section_problem($data['course_section'])) {
        $errors['course_section'] = $problem;
    }

    if (!$errors) {
        $password = temporary_password();
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                "INSERT INTO users (student_no, full_name, email, course_section, password_hash, role, is_active)
                 VALUES (?, ?, ?, ?, ?, 'org_admin', 1)"
            )->execute([$data['student_no'], $data['full_name'], $data['email'], $data['course_section'], password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO org_admins (user_id, organization_id) VALUES (?, ?)')->execute([$userId, (int) $org['id']]);
            $pdo->commit();
        } catch (PDOException $ex) {
            $pdo->rollBack();
            // Someone registered the same email or student number in the meantime.
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $errors['email'] = 'An account with this email or student number already exists. Assign it on the organization page instead.';
        }

        if (!$errors) {
            $_SESSION['_temp_password'] = ['user_id' => $userId, 'password' => $password];
            flash('success', $data['full_name'] . ' can now log in at the officer login as an admin of ' . $org['acronym'] . '.');
            redirect('admin/users/view.php?id=' . $userId);
        }
    }
}

$pageTitle = 'New org admin for ' . $org['acronym'];
$adminNav = 'organizations';
require __DIR__ . '/../../includes/admin_header.php';
?>

<p><a href="<?= e(url($back)) ?>">&larr; Back to <?= e($org['acronym']) ?></a></p>

<p class="muted">For an officer who does not have an account yet. If they already registered, assign them on the organization page instead.
The account gets a temporary password, shown once on the next page. Give it to them and ask them to change it under Profile after logging in.</p>

<?php if ($errors): ?>
    <div class="alert alert-error" role="alert">Please fix the highlighted fields.</div>
<?php endif; ?>

<form class="form" method="post" action="<?= e(url('admin/organizations/new-admin.php?org=' . $org['id'])) ?>">
    <?= csrf_field() ?>
    <?php foreach ($fields as $field => [$label, $type, $max]): ?>
        <div class="form-group">
            <label for="<?= e($field) ?>"><?= e($label) ?> <span class="required" aria-hidden="true">*</span></label>
            <input class="<?= e(input_class($errors, $field)) ?>" id="<?= e($field) ?>" name="<?= e($field) ?>" type="<?= e($type) ?>"
                   value="<?= e(old($field, '')) ?>" required maxlength="<?= e($max) ?>"<?= error_attrs($errors, $field) ?>>
            <?= field_error($errors, $field) ?>
        </div>
    <?php endforeach; ?>
    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Create org admin</button>
        <a class="btn" href="<?= e(url($back)) ?>">Cancel</a>
    </div>
</form>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
