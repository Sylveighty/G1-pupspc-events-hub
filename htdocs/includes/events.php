<?php
declare(strict_types=1);

/*
 * Public event queries. Lists show published events of active organizations,
 * plus completed ones in past lists. "taken" is pending plus approved registrations.
 */

const PUBLIC_EVENT_COLUMNS = "
    ev.id, ev.title, ev.description, ev.start_at, ev.end_at, ev.registration_deadline,
    ev.capacity, ev.requires_approval, ev.banner_path, ev.banner_card_path, ev.status,
    o.id AS org_id, o.acronym, o.full_name AS org_name, o.slug AS org_slug, o.logo_path AS org_logo,
    c.name AS category, v.name AS venue, v.location AS venue_location,
    (SELECT COUNT(*) FROM registrations r
     WHERE r.event_id = ev.id AND r.status IN ('pending', 'approved')) AS taken";

const PUBLIC_EVENT_JOINS = '
    FROM events ev
    JOIN organizations o ON o.id = ev.organization_id
    JOIN categories c ON c.id = ev.category_id
    JOIN venues v ON v.id = ev.venue_id';

/**
 * WHERE clause and parameters for a public list. Supported filters:
 *   q (title or description), org_id, category_id, when ('upcoming' or 'past').
 * Built from fixed SQL pieces; every value is a bound parameter.
 */
function public_event_where(array $filters): array
{
    // Upcoming lists show published events only. Past lists also include
    // completed events, since officers mark finished events as completed.
    $when = $filters['when'] ?? '';
    if ($when === 'upcoming') {
        $where = ["ev.status = 'published'", 'ev.start_at >= NOW()'];
    } elseif ($when === 'past') {
        $where = ["ev.status IN ('published', 'completed')", 'ev.start_at < NOW()'];
    } else {
        $where = ["(ev.status = 'published' OR (ev.status = 'completed' AND ev.start_at < NOW()))"];
    }
    $where[] = 'o.is_active = 1';
    $params = [];

    if (($filters['q'] ?? '') !== '') {
        $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
        $where[] = '(ev.title LIKE ? OR ev.description LIKE ?)';
        array_push($params, $like, $like);
    }
    if (!empty($filters['org_id'])) {
        $where[] = 'ev.organization_id = ?';
        $params[] = (int) $filters['org_id'];
    }
    if (!empty($filters['category_id'])) {
        $where[] = 'ev.category_id = ?';
        $params[] = (int) $filters['category_id'];
    }
    return ['WHERE ' . implode(' AND ', $where), $params];
}

function count_public_events(array $filters): int
{
    [$where, $params] = public_event_where($filters);
    $stmt = db()->prepare('SELECT COUNT(*) ' . PUBLIC_EVENT_JOINS . ' ' . $where);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

/**
 * Published events matching $filters. Upcoming events come first (soonest
 * first), then past events (most recent first).
 */
function find_public_events(array $filters, int $limit, int $offset = 0): array
{
    [$where, $params] = public_event_where($filters);
    $order = ($filters['when'] ?? '') === 'past'
        ? 'ev.start_at DESC'
        : 'ev.start_at < NOW(), CASE WHEN ev.start_at >= NOW() THEN ev.start_at END ASC, ev.start_at DESC';
    $stmt = db()->prepare(
        'SELECT ' . PUBLIC_EVENT_COLUMNS . ' ' . PUBLIC_EVENT_JOINS . ' ' . $where
        . ' ORDER BY ' . $order . ', ev.id'
        . ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset)
    );
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * One event for the details page: published, cancelled or completed, from an
 * active organization. Drafts and hidden orgs return null (shown as 404).
 */
function find_public_event(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT ' . PUBLIC_EVENT_COLUMNS . ' ' . PUBLIC_EVENT_JOINS . "
         WHERE ev.id = ? AND ev.status IN ('published', 'cancelled', 'completed') AND o.is_active = 1"
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Active organizations, for the Organizations page and the org filter. */
function active_organizations(): array
{
    return db()->query(
        "SELECT o.id, o.acronym, o.full_name, o.slug, o.course_college, o.logo_path,
                (SELECT COUNT(*) FROM events ev
                 WHERE ev.organization_id = o.id AND ev.status = 'published' AND ev.start_at >= NOW()) AS upcoming_count
         FROM organizations o WHERE o.is_active = 1 ORDER BY o.acronym"
    )->fetchAll();
}

function slots_left(array $event): int
{
    return max(0, (int) $event['capacity'] - (int) $event['taken']);
}

function registration_closed(array $event): bool
{
    return strtotime($event['registration_deadline']) < time();
}

/**
 * Why a new registration is not possible right now, or null when it is.
 * Mirrors the server-side rules in Section 4.4 for display purposes.
 */
function registration_block_reason(array $event): ?string
{
    if ($event['status'] === 'cancelled') {
        return 'This event has been cancelled.';
    }
    if ($event['status'] === 'completed' || strtotime($event['start_at']) <= time()) {
        return 'This event has already started or ended.';
    }
    if ($event['status'] !== 'published') {
        return 'Registration is not open for this event.';
    }
    if (registration_closed($event)) {
        return 'Registration closed on ' . format_datetime($event['registration_deadline']) . '.';
    }
    if (slots_left($event) === 0) {
        return 'This event is full.';
    }
    return null;
}

/**
 * Whether a full event takes waitlist sign-ups: published, not started, before
 * the registration deadline, and with no slots left.
 */
function waitlist_open(array $event): bool
{
    return $event['status'] === 'published'
        && strtotime($event['start_at']) > time()
        && !registration_closed($event)
        && slots_left($event) === 0;
}

/**
 * Fill free slots of $eventId from its waitlist, earliest sign-up first.
 * The caller must hold a transaction with the event row locked (FOR UPDATE).
 * Promoted registrations become pending or approved like a normal sign-up and
 * keep their ticket code. Nothing moves once the event has started or if it is
 * not published. Returns how many were promoted.
 */
function promote_waitlist(PDO $pdo, int $eventId): int
{
    $stmt = $pdo->prepare(
        "SELECT ev.capacity, ev.requires_approval, ev.status, ev.start_at,
                (SELECT COUNT(*) FROM registrations r
                 WHERE r.event_id = ev.id AND r.status IN ('pending', 'approved')) AS taken
         FROM events ev WHERE ev.id = ?"
    );
    $stmt->execute([$eventId]);
    $event = $stmt->fetch();
    if (!$event || $event['status'] !== 'published' || strtotime($event['start_at']) <= time()) {
        return 0;
    }
    $free = (int) $event['capacity'] - (int) $event['taken'];
    if ($free <= 0) {
        return 0;
    }

    $stmt = $pdo->prepare(
        "SELECT id FROM registrations WHERE event_id = ? AND status = 'waitlisted'
         ORDER BY registered_at, id LIMIT " . $free . ' FOR UPDATE'
    );
    $stmt->execute([$eventId]);
    $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    if (!$ids) {
        return 0;
    }
    $newStatus = (int) $event['requires_approval'] === 1 ? 'pending' : 'approved';
    $update = $pdo->prepare("UPDATE registrations SET status = ? WHERE id = ? AND status = 'waitlisted'");
    foreach ($ids as $id) {
        $update->execute([$newStatus, $id]);
    }
    return count($ids);
}

/** Lock the event row and promote from its waitlist, in a transaction of its own. */
function promote_waitlist_now(int $eventId): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('SELECT id FROM events WHERE id = ? FOR UPDATE')->execute([$eventId]);
        $promoted = promote_waitlist($pdo, $eventId);
        $pdo->commit();
        return $promoted;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}

/** 1-based place in the event's waitlist for a waitlisted registration. */
function waitlist_position(int $eventId, int $registrationId): int
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM registrations w
         JOIN registrations me ON me.id = ?
         WHERE w.event_id = ? AND w.status = 'waitlisted'
           AND (w.registered_at < me.registered_at OR (w.registered_at = me.registered_at AND w.id <= me.id))"
    );
    $stmt->execute([$registrationId, $eventId]);
    return max(1, (int) $stmt->fetchColumn());
}

/* ---------- Registration (Section 4.4) ---------- */

const TICKET_CODE_LENGTH = 12;
// No 0/O or 1/I, so codes typed in by hand at check-in are not misread.
const TICKET_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

/** A random ticket code that is not used by any registration yet. */
function new_ticket_code(): string
{
    $exists = db()->prepare('SELECT 1 FROM registrations WHERE ticket_code = ?');
    $last = strlen(TICKET_CODE_ALPHABET) - 1;
    do {
        $code = '';
        for ($i = 0; $i < TICKET_CODE_LENGTH; $i++) {
            $code .= TICKET_CODE_ALPHABET[random_int(0, $last)];
        }
        $exists->execute([$code]);
    } while ($exists->fetchColumn());
    return $code;
}

/**
 * Register $userId for $eventId, enforcing every rule in Section 4.4.
 *
 * The event row is locked with SELECT ... FOR UPDATE so the capacity check and
 * the insert happen as one step: two people cannot take the last slot at once.
 * A cancelled or rejected registration is reactivated instead of duplicated.
 *
 * With $joinWaitlist, a full event takes the user as 'waitlisted' instead of
 * refusing. Without it, a full event is refused, so someone who clicked
 * "Register" is never put on a waitlist they did not ask for.
 *
 * Returns ['ok' => true, 'registration_id' => int, 'status' => 'pending'|'approved'|'waitlisted']
 * or ['ok' => false, 'error' => message].
 */
function register_for_event(int $userId, int $eventId, bool $joinWaitlist = false): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT ev.id, ev.title, ev.status, ev.start_at, ev.registration_deadline, ev.capacity,
                    ev.requires_approval, o.is_active AS org_active
             FROM events ev JOIN organizations o ON o.id = ev.organization_id
             WHERE ev.id = ? FOR UPDATE'
        );
        $stmt->execute([$eventId]);
        $event = $stmt->fetch();

        if (!$event || in_array($event['status'], ['draft', 'pending_review'], true) || (int) $event['org_active'] !== 1) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'That event does not exist or is not open for registration.'];
        }

        $stmt = $pdo->prepare('SELECT id, status FROM registrations WHERE event_id = ? AND user_id = ? FOR UPDATE');
        $stmt->execute([$eventId, $userId]);
        $existing = $stmt->fetch();
        if ($existing && in_array($existing['status'], ['pending', 'approved'], true)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'You are already registered for this event.'];
        }
        if ($existing && $existing['status'] === 'waitlisted') {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'You are already on the waitlist for this event.'];
        }

        // People already waiting get any free slot first, so nobody jumps the queue.
        promote_waitlist($pdo, $eventId);

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE event_id = ? AND status IN ('pending', 'approved')");
        $stmt->execute([$eventId]);
        $event['taken'] = (int) $stmt->fetchColumn();

        if ($reason = registration_block_reason($event)) {
            if ($joinWaitlist && waitlist_open($event)) {
                $status = 'waitlisted';
            } else {
                // Commit, not roll back: keep any promotion made above.
                $pdo->commit();
                if (!$joinWaitlist && waitlist_open($event)) {
                    $reason = 'This event just filled up. You can join the waitlist instead.';
                }
                return ['ok' => false, 'error' => $reason];
            }
        } else {
            // A slot is free, so a waitlist request simply registers normally.
            $status = (int) $event['requires_approval'] === 1 ? 'pending' : 'approved';
        }
        $code = new_ticket_code();

        if ($existing) {
            $pdo->prepare(
                'UPDATE registrations
                 SET status = ?, ticket_code = ?, registered_at = NOW(), checked_in_at = NULL
                 WHERE id = ?'
            )->execute([$status, $code, (int) $existing['id']]);
            $registrationId = (int) $existing['id'];
        } else {
            $pdo->prepare('INSERT INTO registrations (event_id, user_id, status, ticket_code) VALUES (?, ?, ?, ?)')
                ->execute([$eventId, $userId, $status, $code]);
            $registrationId = (int) $pdo->lastInsertId();
        }

        $pdo->commit();
        return ['ok' => true, 'registration_id' => $registrationId, 'status' => $status, 'title' => $event['title']];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // A double-click can race past the checks above; the unique key on
        // (event_id, user_id) stops the second insert.
        if ($ex instanceof PDOException && $ex->getCode() === '23000') {
            return ['ok' => false, 'error' => 'You are already registered for this event.'];
        }
        throw $ex;
    }
}

/**
 * The user's own registration with its event, or null. Every page that takes a
 * registration ID from the request goes through this, so ownership is always checked.
 */
function find_own_registration(int $registrationId, int $userId): ?array
{
    $stmt = db()->prepare(
        'SELECT r.id, r.user_id, r.status, r.ticket_code, r.registered_at, r.checked_in_at,
                ev.id AS event_id, ev.title, ev.start_at, ev.end_at, ev.status AS event_status,
                v.name AS venue, v.location AS venue_location,
                o.acronym, o.full_name AS org_name, o.logo_path AS org_logo
         FROM registrations r
         JOIN events ev ON ev.id = r.event_id
         JOIN venues v ON v.id = ev.venue_id
         JOIN organizations o ON o.id = ev.organization_id
         WHERE r.id = ? AND r.user_id = ?'
    );
    $stmt->execute([$registrationId, $userId]);
    return $stmt->fetch() ?: null;
}

/** Whether the registration exists at all, for telling 403 (someone else's) from 404. */
function registration_exists(int $registrationId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM registrations WHERE id = ?');
    $stmt->execute([$registrationId]);
    return (bool) $stmt->fetchColumn();
}

/** Pending, approved or waitlisted, before the event starts: the only registrations a student may cancel. */
function can_cancel_registration(array $registration): bool
{
    return in_array($registration['status'], ['pending', 'approved', 'waitlisted'], true)
        && $registration['checked_in_at'] === null
        && strtotime($registration['start_at']) > time();
}
