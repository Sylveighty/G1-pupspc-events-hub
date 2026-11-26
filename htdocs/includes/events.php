<?php
declare(strict_types=1);

/*
 * Public event queries. Lists only ever show published events of active
 * organizations. "taken" is pending plus approved registrations.
 */

const PUBLIC_EVENT_COLUMNS = "
    ev.id, ev.title, ev.description, ev.start_at, ev.end_at, ev.registration_deadline,
    ev.capacity, ev.requires_approval, ev.banner_path, ev.status,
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
    $where = ["ev.status = 'published'", 'o.is_active = 1'];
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
    if (($filters['when'] ?? '') === 'upcoming') {
        $where[] = 'ev.start_at >= NOW()';
    } elseif (($filters['when'] ?? '') === 'past') {
        $where[] = 'ev.start_at < NOW()';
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
