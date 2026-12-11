<?php
declare(strict_types=1);

/*
 * Helpers shared by the admin registration, check-in and certificate pages.
 * Every lookup goes through admin_org_ids() / can_manage_org(), so org admins
 * only ever reach their own organizations' records.
 */

const REGISTRATION_STATUSES = ['pending' => 'Pending', 'approved' => 'Approved', 'waitlisted' => 'Waitlisted', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'];

/** SQL condition and params limiting events to the admin's organizations. $alias is the events table alias. */
function admin_event_scope(string $alias = 'ev'): array
{
    $ids = admin_org_ids();
    if ($ids === null) {
        return ['1 = 1', []];
    }
    if (!$ids) {
        return ['1 = 0', []];
    }
    return [$alias . '.organization_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids];
}

/** Events the admin may manage, newest first, with registration counts. For the event pickers. */
function admin_event_choices(array $statuses = ['published', 'completed', 'cancelled']): array
{
    [$scope, $params] = admin_event_scope();
    $in = implode(',', array_fill(0, count($statuses), '?'));
    $stmt = db()->prepare(
        "SELECT ev.id, ev.title, ev.start_at, ev.status, ev.capacity, o.acronym,
                SUM(r.status = 'pending') AS pending,
                SUM(r.status = 'approved') AS approved,
                SUM(r.checked_in_at IS NOT NULL) AS checked_in
         FROM events ev
         JOIN organizations o ON o.id = ev.organization_id
         LEFT JOIN registrations r ON r.event_id = ev.id
         WHERE $scope AND ev.status IN ($in)
         GROUP BY ev.id, ev.title, ev.start_at, ev.status, ev.capacity, o.acronym
         ORDER BY ev.start_at DESC"
    );
    $stmt->execute([...$params, ...$statuses]);
    return $stmt->fetchAll();
}

/**
 * The event named by ?event_id=, or null when none was given.
 * Unknown IDs are a 404 and other organizations' events a 403.
 */
function admin_event_from_request(): ?array
{
    if (!isset($_GET['event_id']) || $_GET['event_id'] === '') {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT ev.*, o.acronym, o.full_name AS org_name, o.logo_path AS org_logo
         FROM events ev JOIN organizations o ON o.id = ev.organization_id
         WHERE ev.id = ?'
    );
    $stmt->execute([int_param($_GET, 'event_id') ?? 0]);
    $event = $stmt->fetch();
    if (!$event) {
        abort(404, 'That event does not exist.');
    }
    if (!can_manage_org((int) $event['organization_id'])) {
        abort(403, 'You can only manage events of your own organization.');
    }
    return $event;
}

/** Counts used on the registration and check-in pages. */
function event_registration_counts(int $eventId): array
{
    $stmt = db()->prepare(
        "SELECT SUM(status = 'pending') AS pending, SUM(status = 'approved') AS approved,
                SUM(status = 'waitlisted') AS waitlisted,
                SUM(status = 'rejected') AS rejected, SUM(status = 'cancelled') AS cancelled,
                SUM(checked_in_at IS NOT NULL) AS checked_in
         FROM registrations WHERE event_id = ?"
    );
    $stmt->execute([$eventId]);
    return array_map('intval', $stmt->fetch());
}

/**
 * Apply an admin action ('approve', 'reject', 'cancel', 'delete') to one
 * registration of one event. Runs in a transaction with the event row locked
 * so approvals cannot push the event past its capacity.
 * Returns ['ok' => bool, 'message' => string].
 */
function admin_update_registration(int $eventId, int $registrationId, string $action): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT capacity FROM events WHERE id = ? FOR UPDATE');
        $stmt->execute([$eventId]);
        $capacity = $stmt->fetchColumn();

        $stmt = $pdo->prepare(
            'SELECT r.id, r.status, r.checked_in_at, u.full_name
             FROM registrations r JOIN users u ON u.id = r.user_id
             WHERE r.id = ? AND r.event_id = ? FOR UPDATE'
        );
        $stmt->execute([$registrationId, $eventId]);
        $reg = $stmt->fetch();

        $fail = static function (string $message) use ($pdo): array {
            $pdo->rollBack();
            return ['ok' => false, 'message' => $message];
        };

        if ($capacity === false || !$reg) {
            return $fail('That registration does not exist for this event.');
        }
        $name = $reg['full_name'];

        switch ($action) {
            case 'approve':
                if ($reg['status'] === 'approved') {
                    return $fail($name . ' is already approved.');
                }
                $stmt = $pdo->prepare(
                    "SELECT COUNT(*) FROM registrations
                     WHERE event_id = ? AND id <> ? AND status IN ('pending', 'approved')"
                );
                $stmt->execute([$eventId, $registrationId]);
                if ((int) $stmt->fetchColumn() >= (int) $capacity) {
                    return $fail('Cannot approve ' . $name . ': the event is at its capacity of ' . $capacity . '.');
                }
                $pdo->prepare("UPDATE registrations SET status = 'approved' WHERE id = ?")->execute([$registrationId]);
                $message = 'Approved ' . $name . '.';
                break;

            case 'reject':
            case 'cancel':
                $newStatus = $action === 'reject' ? 'rejected' : 'cancelled';
                if ($reg['checked_in_at'] !== null) {
                    return $fail($name . ' has already checked in, so the registration cannot be ' . $newStatus . '.');
                }
                if (!in_array($reg['status'], ['pending', 'approved', 'waitlisted'], true)) {
                    return $fail('Only pending, approved or waitlisted registrations can be ' . $newStatus . '.');
                }
                $pdo->prepare('UPDATE registrations SET status = ? WHERE id = ?')->execute([$newStatus, $registrationId]);
                $message = ucfirst($newStatus) . ' the registration of ' . $name . '.';
                break;

            case 'delete':
                // Any issued certificate is removed with it (ON DELETE CASCADE).
                $pdo->prepare('DELETE FROM registrations WHERE id = ?')->execute([$registrationId]);
                $message = 'Deleted the registration of ' . $name . '.';
                break;

            default:
                return $fail('Unknown action.');
        }

        // A slot given up by a pending or approved registration goes to the waitlist.
        $promoted = 0;
        if ($action !== 'approve' && in_array($reg['status'], ['pending', 'approved'], true)) {
            $promoted = promote_waitlist($pdo, $eventId);
            if ($promoted > 0) {
                $message .= ' ' . $promoted . ' ' . ($promoted === 1 ? 'person moved' : 'people moved') . ' up from the waitlist.';
            }
        }

        $pdo->commit();
        return ['ok' => true, 'message' => $message, 'promoted' => $promoted];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}

/** Events waiting for approval. Only super admins review them, so others get 0. */
function pending_review_count(): int
{
    if (!is_super_admin()) {
        return 0;
    }
    return (int) db()->query("SELECT COUNT(*) FROM events WHERE status = 'pending_review'")->fetchColumn();
}

/**
 * Approve (publish) or return to draft an event in 'pending_review'.
 * Super admins only: org admins submit events for review but cannot publish them.
 * Returning needs a note telling the org admin what to fix; approving clears it.
 * The status is checked again in the UPDATE, so two admins acting at once
 * cannot both succeed. Returns ['ok' => bool, 'message' => string].
 */
function admin_review_event(int $eventId, string $action, string $note = ''): array
{
    if (!in_array($action, ['approve', 'return'], true)) {
        return ['ok' => false, 'message' => 'Unknown action.'];
    }
    $note = trim(str_replace("\r\n", "\n", $note));
    if ($action === 'return' && $note === '') {
        return ['ok' => false, 'message' => 'Add a note saying what the organization should change.'];
    }
    if (mb_strlen($note) > EVENT_REVIEW_NOTE_MAX) {
        return ['ok' => false, 'message' => 'The note must be ' . EVENT_REVIEW_NOTE_MAX . ' characters or fewer.'];
    }
    $stmt = db()->prepare(
        'SELECT ev.id, ev.title, ev.status, ev.organization_id, o.acronym, o.is_active AS org_active
         FROM events ev JOIN organizations o ON o.id = ev.organization_id WHERE ev.id = ?'
    );
    $stmt->execute([$eventId]);
    $event = $stmt->fetch();
    if (!$event) {
        return ['ok' => false, 'message' => 'That event no longer exists.'];
    }
    if (!is_super_admin()) {
        abort(403, 'Only super admins can approve events.');
    }

    $newStatus = $action === 'approve' ? 'published' : 'draft';
    $stmt = db()->prepare("UPDATE events SET status = ?, review_note = ? WHERE id = ? AND status = 'pending_review'");
    $stmt->execute([$newStatus, $action === 'return' ? $note : null, $eventId]);
    if ($stmt->rowCount() === 0) {
        return ['ok' => false, 'message' => '"' . $event['title'] . '" is no longer waiting for approval.'];
    }

    if ($action === 'return') {
        return ['ok' => true, 'message' => '"' . $event['title'] . '" was returned to draft with your note.'];
    }
    $message = 'Approved and published "' . $event['title'] . '".';
    if ((int) $event['org_active'] !== 1) {
        $message .= ' It stays hidden from the public site until ' . $event['acronym'] . ' is activated.';
    }
    return ['ok' => true, 'message' => $message];
}

/** Ticket codes are typed with spaces or lowercase sometimes; keep only letters and digits. */
function normalize_ticket_code(string $code): string
{
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
}

/**
 * Check in a ticket for $eventId (Section 5.6).
 * Returns ['ok' => true, 'name' => ..., 'student_no' => ...] or ['ok' => false, 'error' => ...].
 */
function check_in_ticket(int $eventId, string $code): array
{
    $code = normalize_ticket_code($code);
    if ($code === '' || strlen($code) > 12) {
        return ['ok' => false, 'error' => 'Invalid ticket code.'];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT r.id, r.event_id, r.status, r.checked_in_at, u.full_name, u.student_no, ev.title, ev.organization_id
             FROM registrations r
             JOIN users u ON u.id = r.user_id
             JOIN events ev ON ev.id = r.event_id
             WHERE r.ticket_code = ? FOR UPDATE'
        );
        $stmt->execute([$code]);
        $reg = $stmt->fetch();

        $error = null;
        if (!$reg) {
            $error = 'Invalid ticket: no registration has the code ' . $code . '.';
        } elseif ((int) $reg['event_id'] !== $eventId) {
            // Name the other event only if it belongs to one of this admin's orgs.
            $error = can_manage_org((int) $reg['organization_id'])
                ? 'Wrong event: this ticket belongs to "' . $reg['title'] . '".'
                : 'Wrong event: this ticket is not for this event.';
        } elseif ($reg['status'] !== 'approved') {
            $error = 'Not approved: the registration of ' . $reg['full_name'] . ' is ' . $reg['status'] . '.';
        } elseif ($reg['checked_in_at'] !== null) {
            $error = 'Already used: ' . $reg['full_name'] . ' checked in at ' . date('M j, g:i A', strtotime($reg['checked_in_at'])) . '.';
        }
        if ($error !== null) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => $error];
        }

        $pdo->prepare('UPDATE registrations SET checked_in_at = NOW() WHERE id = ?')->execute([(int) $reg['id']]);
        $pdo->commit();
        return ['ok' => true, 'name' => $reg['full_name'], 'student_no' => $reg['student_no']];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}

/** The user named by $_GET['id'] (or $_POST['id']), or a 404. */
function admin_user_from_request(array $source): array
{
    $stmt = db()->prepare('SELECT id, student_no, full_name, email, course_section, role, is_active, created_at, updated_at FROM users WHERE id = ?');
    $stmt->execute([int_param($source, 'id') ?? 0]);
    $user = $stmt->fetch();
    if (!$user) {
        abort(404, 'That user does not exist.');
    }
    return $user;
}
