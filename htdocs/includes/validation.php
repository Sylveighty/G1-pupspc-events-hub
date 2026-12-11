<?php
declare(strict_types=1);

/*
 * Validation for admin records. Each *_from_post() reads its form from $_POST
 * and returns [$data, $errors].
 */

/** Error for a category name, or null. $exceptId skips the record being edited. */
function category_name_problem(string $name, ?int $exceptId): ?string
{
    $length = mb_strlen($name);
    if ($length === 0) {
        return 'Name is required.';
    }
    if ($length < 2 || $length > 50) {
        return 'Name must be 2 to 50 characters.';
    }
    $stmt = db()->prepare('SELECT 1 FROM categories WHERE name = ? AND id <> ?');
    $stmt->execute([$name, $exceptId ?? 0]);
    return $stmt->fetchColumn() ? 'A category with this name already exists.' : null;
}

/**
 * Read and validate the venue form. Returns [$data, $errors].
 * When editing, max capacity cannot drop below an existing event's capacity.
 */
function venue_from_post(?int $venueId): array
{
    $data = [
        'name'         => normalize_spaces(post_string('name')),
        'location'     => normalize_spaces(post_string('location')),
        'max_capacity' => post_string('max_capacity'),
    ];
    $errors = [];

    $length = mb_strlen($data['name']);
    if ($length === 0) {
        $errors['name'] = 'Name is required.';
    } elseif ($length < 2 || $length > 100) {
        $errors['name'] = 'Name must be 2 to 100 characters.';
    }

    if (mb_strlen($data['location']) > 150) {
        $errors['location'] = 'Location must be 150 characters or fewer.';
    }

    $max = filter_var($data['max_capacity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
    if ($data['max_capacity'] === '') {
        $errors['max_capacity'] = 'Maximum capacity is required.';
    } elseif ($max === false) {
        $errors['max_capacity'] = 'Maximum capacity must be a whole number from 1 to 100,000.';
    } else {
        $data['max_capacity'] = $max;
        if ($venueId !== null) {
            $stmt = db()->prepare('SELECT MAX(capacity) FROM events WHERE venue_id = ?');
            $stmt->execute([$venueId]);
            $largest = (int) $stmt->fetchColumn();
            if ($largest > $max) {
                $errors['max_capacity'] = 'An event at this venue already has a capacity of ' . $largest . '. Maximum capacity cannot be lower than that.';
            }
        }
    }

    return [$data, $errors];
}

const ORG_LOGO_MAX_BYTES = 1048576;

/** URL slug from an acronym, e.g. "JPIA" -> "jpia", "A&B Org" -> "a-b-org". */
function slugify(string $value): string
{
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($value)) ?? '', '-');
}

/**
 * Read and validate the organization form, then store the logo if one was sent.
 * Returns [$data, $errors]. $existing is the current row when editing.
 * The logo is only stored once every other field is valid, so a rejected
 * form never leaves an orphan file behind.
 */
function organization_from_post(?array $existing, bool $profileOnly = false): array
{
    $data = [
        'acronym'        => strtoupper(normalize_spaces(post_string('acronym'))),
        'full_name'      => normalize_spaces(post_string('full_name')),
        'course_college' => normalize_spaces(post_string('course_college')),
        'description'    => trim(str_replace("\r\n", "\n", post_string('description'))),
        'is_active'      => isset($_POST['is_active']) ? 1 : 0,
        'remove_logo'    => isset($_POST['remove_logo']),
    ];
    $errors = [];
    $exceptId = (int) ($existing['id'] ?? 0);

    // Org admins (My organization) edit only the profile. The acronym (which sets
    // the web address and certificate numbers) and Active stay as they are.
    if ($profileOnly && $existing) {
        $data['acronym'] = $existing['acronym'];
        $data['slug'] = $existing['slug'];
        $data['is_active'] = (int) $existing['is_active'];
    } elseif ($data['acronym'] === '') {
        $errors['acronym'] = 'Acronym is required.';
    } elseif (!preg_match('/^[A-Z0-9][A-Z0-9&-]{1,19}$/', $data['acronym'])) {
        $errors['acronym'] = 'Use 2 to 20 letters or numbers (hyphens and & allowed), e.g. JPIA.';
    } else {
        $data['slug'] = slugify($data['acronym']);
        $stmt = db()->prepare('SELECT acronym, slug FROM organizations WHERE (acronym = ? OR slug = ?) AND id <> ?');
        $stmt->execute([$data['acronym'], $data['slug'], $exceptId]);
        if ($clash = $stmt->fetch()) {
            $errors['acronym'] = $clash['acronym'] === $data['acronym']
                ? 'An organization with this acronym already exists.'
                : 'This acronym gives the same web address as ' . $clash['acronym'] . '. Choose a different acronym.';
        }
    }

    $length = mb_strlen($data['full_name']);
    if ($length === 0) {
        $errors['full_name'] = 'Full name is required.';
    } elseif ($length < 3 || $length > 150) {
        $errors['full_name'] = 'Full name must be 3 to 150 characters.';
    }

    if (mb_strlen($data['course_college']) > 100) {
        $errors['course_college'] = 'Course or college must be 100 characters or fewer.';
    }
    if (mb_strlen($data['description']) > 2000) {
        $errors['description'] = 'Description must be 2,000 characters or fewer.';
    }

    // Keep at least one active organization so the public site always has a home org.
    if ($existing && (int) $existing['is_active'] === 1 && $data['is_active'] === 0) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM organizations WHERE is_active = 1 AND id <> ?');
        $stmt->execute([$exceptId]);
        if ((int) $stmt->fetchColumn() === 0) {
            $errors['is_active'] = 'This is the only active organization. Activate another one before deactivating it.';
        }
    }

    $data['logo_path'] = $existing['logo_path'] ?? null;
    $data['new_logo'] = null;
    if (!$errors) {
        $upload = store_uploaded_image('logo', 'logos', ORG_LOGO_MAX_BYTES);
        if (isset($upload['error'])) {
            $errors['logo'] = $upload['error'];
        } elseif ($upload['path'] !== null) {
            $data['new_logo'] = $upload['path'];
            $data['logo_path'] = $upload['path'];
        } elseif ($data['remove_logo']) {
            $data['logo_path'] = null;
        }
    }

    return [$data, $errors];
}

const EVENT_BANNER_MAX_BYTES = 2097152;
const EVENT_REVIEW_NOTE_MAX = 500;
const EVENT_STATUSES = ['draft' => 'Draft', 'pending_review' => 'Pending review', 'published' => 'Published', 'cancelled' => 'Cancelled', 'completed' => 'Completed'];

/**
 * Statuses the logged-in admin may pick. Only super admins publish: org admins
 * send events to Pending review, and may keep Published only on an event that
 * is already published (so editing a live event does not unpublish it).
 */
function event_status_options(?array $existing): array
{
    $options = EVENT_STATUSES;
    if (!is_super_admin() && ($existing['status'] ?? null) !== 'published') {
        unset($options['published']);
    }
    return $options;
}

/**
 * Organizations the logged-in admin may pick for an event. Super admins get every
 * active org; org admins get only their assigned orgs. $includeOrgId keeps an
 * edited event's current org in the list even if it was deactivated since.
 */
function event_org_options(?int $includeOrgId = null): array
{
    $ids = admin_org_ids();
    if ($ids === null) {
        $stmt = db()->prepare(
            'SELECT id, acronym, full_name, is_active FROM organizations
             WHERE is_active = 1 OR id = ? ORDER BY acronym'
        );
        $stmt->execute([$includeOrgId ?? 0]);
        return $stmt->fetchAll();
    }
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT id, acronym, full_name, is_active FROM organizations WHERE id IN ($placeholders) ORDER BY acronym"
    );
    $stmt->execute($ids);
    return $stmt->fetchAll();
}

/**
 * Extra sentence for the "event saved" message: where a pending event goes, and
 * a warning when a published event will not show because its org is inactive.
 */
function event_saved_note(array $data, array $orgOptions): string
{
    if ($data['status'] === 'pending_review') {
        return ' It is waiting for a super admin to approve it and stays hidden until then.';
    }
    foreach ($orgOptions as $o) {
        if ((int) $o['id'] === $data['organization_id'] && (int) $o['is_active'] !== 1 && $data['status'] === 'published') {
            return ' Note: ' . $o['acronym'] . ' is inactive, so this event is hidden from the public site until a super admin activates the organization.';
        }
    }
    return '';
}

/** Pending plus approved registrations: the seats an event has already given out. */
function active_registration_count(int $eventId): int
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM registrations WHERE event_id = ? AND status IN ('pending', 'approved')");
    $stmt->execute([$eventId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Read and validate the event form (Section 5.3), then store the banner if one
 * was sent. Returns [$data, $errors]. $existing is the current row when editing.
 */
function event_from_post(?array $existing, array $orgOptions): array
{
    $data = [
        'organization_id'       => int_param($_POST, 'organization_id'),
        'title'                 => normalize_spaces(post_string('title')),
        'description'           => trim(str_replace("\r\n", "\n", post_string('description'))),
        'category_id'           => int_param($_POST, 'category_id'),
        'venue_id'              => int_param($_POST, 'venue_id'),
        'start_at'              => parse_datetime_local(post_string('start_at')),
        'end_at'                => parse_datetime_local(post_string('end_at')),
        'registration_deadline' => parse_datetime_local(post_string('registration_deadline')),
        'capacity'              => post_string('capacity'),
        'requires_approval'     => post_string('requires_approval') === '1' ? 1 : 0,
        'status'                => post_string('status'),
    ];
    $errors = [];

    // Organization: must be one this admin may use. Tampered IDs fail here.
    $allowedOrgIds = array_map(static fn ($o) => (int) $o['id'], $orgOptions);
    if ($data['organization_id'] === null || !in_array($data['organization_id'], $allowedOrgIds, true)) {
        $errors['organization_id'] = 'Choose an organization.';
    }

    $length = mb_strlen($data['title']);
    if ($length === 0) {
        $errors['title'] = 'Title is required.';
    } elseif ($length < 3 || $length > 150) {
        $errors['title'] = 'Title must be 3 to 150 characters.';
    }

    if ($data['description'] === '') {
        $errors['description'] = 'Description is required.';
    } elseif (mb_strlen($data['description']) > 10000) {
        $errors['description'] = 'Description must be 10,000 characters or fewer.';
    }

    $stmt = db()->prepare('SELECT id FROM categories WHERE id = ?');
    $stmt->execute([$data['category_id'] ?? 0]);
    if (!$stmt->fetch()) {
        $errors['category_id'] = 'Choose a category.';
    }

    $stmt = db()->prepare('SELECT id, name, max_capacity FROM venues WHERE id = ?');
    $stmt->execute([$data['venue_id'] ?? 0]);
    $venue = $stmt->fetch();
    if (!$venue) {
        $errors['venue_id'] = 'Choose a venue.';
    }

    foreach (['start_at' => 'Start', 'end_at' => 'End', 'registration_deadline' => 'Registration deadline'] as $field => $label) {
        if ($data[$field] === null) {
            $errors[$field] = post_string($field) === '' ? $label . ' date and time is required.' : 'Enter a valid date and time.';
        }
    }
    if (!isset($errors['start_at']) && !isset($errors['end_at']) && $data['end_at'] <= $data['start_at']) {
        $errors['end_at'] = 'End must be after the start.';
    }
    if (!isset($errors['start_at']) && !isset($errors['registration_deadline']) && $data['registration_deadline'] > $data['start_at']) {
        $errors['registration_deadline'] = 'Registration deadline must be on or before the start.';
    }

    $capacity = filter_var($data['capacity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
    if ($data['capacity'] === '') {
        $errors['capacity'] = 'Capacity is required.';
    } elseif ($capacity === false) {
        $errors['capacity'] = 'Capacity must be a positive whole number.';
    } else {
        $data['capacity'] = $capacity;
        if ($venue && $capacity > (int) $venue['max_capacity']) {
            $errors['capacity'] = $venue['name'] . ' holds at most ' . $venue['max_capacity'] . ' people.';
        } elseif ($existing) {
            $taken = active_registration_count((int) $existing['id']);
            if ($capacity < $taken) {
                $errors['capacity'] = 'This event already has ' . $taken . ' active registrations. Capacity cannot be lower than that.';
            }
        }
    }

    if (!isset(EVENT_STATUSES[$data['status']])) {
        $errors['status'] = 'Choose a status.';
    } elseif (!isset(event_status_options($existing)[$data['status']])) {
        $errors['status'] = 'Only a super admin can publish an event. Set it to Pending review to submit it for approval.';
    } elseif ($data['status'] === 'completed' && !isset($errors['start_at']) && strtotime($data['start_at']) > time()) {
        // A completed event leaves the upcoming list and can issue certificates, so it must have started.
        $errors['status'] = 'An event can only be marked Completed once it has started ('
            . format_datetime($data['start_at']) . ').';
    }

    // banner_card_path is a cropped copy of the banner for event cards, made in the
    // browser (main.js) and sent as a second file. A new or removed banner drops
    // the old crop, since it belonged to the old image.
    $data['banner_path'] = $existing['banner_path'] ?? null;
    $data['banner_card_path'] = $existing['banner_card_path'] ?? null;
    $data['new_banner'] = null;
    $data['new_banner_card'] = null;
    if (!$errors) {
        $upload = store_uploaded_image('banner', 'banners', EVENT_BANNER_MAX_BYTES);
        if (isset($upload['error'])) {
            $errors['banner'] = $upload['error'];
        } elseif ($upload['path'] !== null) {
            $data['new_banner'] = $upload['path'];
            $data['banner_path'] = $upload['path'];
            $data['banner_card_path'] = null;
        } elseif (isset($_POST['remove_banner'])) {
            $data['banner_path'] = null;
            $data['banner_card_path'] = null;
        }
    }
    if (!$errors && $data['banner_path'] !== null) {
        $card = store_uploaded_image('banner_card', 'banners', EVENT_BANNER_MAX_BYTES);
        if (isset($card['error'])) {
            $errors['banner'] = 'The cropped card image could not be saved. ' . $card['error'];
            delete_uploaded_file($data['new_banner']);
            $data['new_banner'] = null;
        } elseif ($card['path'] !== null) {
            $data['new_banner_card'] = $card['path'];
            $data['banner_card_path'] = $card['path'];
        }
    }

    return [$data, $errors];
}

const USER_ROLES = ['student' => 'Student', 'org_admin' => 'Org admin', 'super_admin' => 'Super admin'];

/** Active super admins other than $exceptUserId. */
function other_active_super_admins(int $exceptUserId): int
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM users WHERE role = 'super_admin' AND is_active = 1 AND id <> ?");
    $stmt->execute([$exceptUserId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Why $actor may not demote, deactivate or delete $target, or null when allowed.
 * Protects against locking everyone out (Section 3).
 */
function user_lockout_problem(array $target, array $actor, string $newRole, int $newActive, bool $deleting = false): ?string
{
    $isSelf = (int) $target['id'] === (int) $actor['id'];
    $wasActiveSuper = $target['role'] === 'super_admin' && (int) $target['is_active'] === 1;
    $staysActiveSuper = !$deleting && $newRole === 'super_admin' && $newActive === 1;

    if ($isSelf && $deleting) {
        return 'You cannot delete your own account.';
    }
    if ($isSelf && $newRole !== $target['role']) {
        return 'You cannot change your own role.';
    }
    if ($isSelf && $newActive === 0) {
        return 'You cannot deactivate your own account.';
    }
    if ($wasActiveSuper && !$staysActiveSuper && other_active_super_admins((int) $target['id']) === 0) {
        return 'This is the last active super admin. Make another account a super admin first.';
    }
    return null;
}

/** Read and validate the admin user form. Returns [$data, $errors]. */
function user_from_post(array $existing, array $actor): array
{
    $data = [
        'full_name'      => normalize_spaces(post_string('full_name')),
        'student_no'     => strtoupper(post_string('student_no')),
        'email'          => strtolower(post_string('email')),
        'course_section' => normalize_spaces(post_string('course_section')),
        'role'           => post_string('role'),
        'is_active'      => isset($_POST['is_active']) ? 1 : 0,
    ];
    $errors = [];
    $id = (int) $existing['id'];

    if ($problem = full_name_problem($data['full_name'])) {
        $errors['full_name'] = $problem;
    }
    if ($problem = student_no_problem($data['student_no'], $id)) {
        $errors['student_no'] = $problem;
    }
    if ($problem = email_problem($data['email'], $id)) {
        $errors['email'] = $problem;
    }
    if ($problem = course_section_problem($data['course_section'])) {
        $errors['course_section'] = $problem;
    }
    if (!isset(USER_ROLES[$data['role']])) {
        $errors['role'] = 'Choose a role.';
    } elseif ($problem = user_lockout_problem($existing, $actor, $data['role'], $data['is_active'])) {
        $errors[$data['role'] !== $existing['role'] ? 'role' : 'is_active'] = $problem;
    }

    return [$data, $errors];
}
