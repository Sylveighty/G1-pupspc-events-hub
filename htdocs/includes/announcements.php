<?php
declare(strict_types=1);

/*
 * Announcements (Section 5.9). An announcement belongs to one organization, or
 * to none (site-wide). Super admins manage all of them; org admins manage only
 * their own organizations' announcements and cannot post site-wide.
 */

const ANNOUNCEMENT_TITLE_MAX = 150;
const ANNOUNCEMENT_BODY_MAX = 2000;
const HOME_ANNOUNCEMENT_LIMIT = 3;

/**
 * Visible announcements for the public pages, newest first. Site-wide ones and
 * those of active organizations. With $orgId, only that organization's.
 */
function public_announcements(int $limit, ?int $orgId = null): array
{
    $sql = 'SELECT a.id, a.title, a.body, a.created_at, o.acronym
            FROM announcements a
            LEFT JOIN organizations o ON o.id = a.organization_id
            WHERE a.is_visible = 1 AND (a.organization_id IS NULL OR o.is_active = 1)';
    $params = [];
    if ($orgId !== null) {
        $sql .= ' AND a.organization_id = ?';
        $params[] = $orgId;
    }
    $stmt = db()->prepare($sql . ' ORDER BY a.created_at DESC, a.id DESC LIMIT ' . max(1, $limit));
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** SQL condition and params limiting announcements to the ones the admin may manage. */
function admin_announcement_scope(): array
{
    $ids = admin_org_ids();
    if ($ids === null) {
        return ['1 = 1', []];
    }
    if (!$ids) {
        return ['1 = 0', []];
    }
    return ['a.organization_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids];
}

/** Whether the logged-in admin may edit or delete $announcement. Site-wide ones are super admin only. */
function can_manage_announcement(array $announcement): bool
{
    if (admin_org_ids() === null) {
        return true;
    }
    return $announcement['organization_id'] !== null && can_manage_org((int) $announcement['organization_id']);
}

/** The announcement named by $source['id']: 404 if unknown, 403 if it belongs to another organization. */
function admin_announcement_from_request(array $source): array
{
    $stmt = db()->prepare('SELECT * FROM announcements WHERE id = ?');
    $stmt->execute([int_param($source, 'id') ?? 0]);
    $announcement = $stmt->fetch();
    if (!$announcement) {
        abort(404, 'That announcement does not exist.');
    }
    if (!can_manage_announcement($announcement)) {
        abort(403, 'You can only manage announcements of your own organization.');
    }
    return $announcement;
}

/**
 * Read and validate the announcement form. $orgOptions are the organizations
 * the admin may pick (from event_org_options()). Returns [$data, $errors].
 */
function announcement_from_post(array $orgOptions): array
{
    $data = [
        'organization_id' => post_string('organization_id'),
        'title'           => normalize_spaces(post_string('title')),
        'body'            => trim(str_replace("\r\n", "\n", post_string('body'))),
        'is_visible'      => post_string('is_visible') === '1' ? 1 : 0,
    ];
    $errors = [];

    if ($data['organization_id'] === '') {
        if (admin_org_ids() !== null) {
            $errors['organization_id'] = 'Choose your organization.';
        }
        $data['organization_id'] = null;
    } else {
        $orgId = filter_var($data['organization_id'], FILTER_VALIDATE_INT);
        $allowed = array_map(static fn (array $o): int => (int) $o['id'], $orgOptions);
        if ($orgId === false || !in_array($orgId, $allowed, true)) {
            $errors['organization_id'] = 'Choose one of your organizations.';
        } else {
            $data['organization_id'] = $orgId;
        }
    }

    $titleLength = mb_strlen($data['title']);
    if ($titleLength === 0) {
        $errors['title'] = 'Title is required.';
    } elseif ($titleLength < 3 || $titleLength > ANNOUNCEMENT_TITLE_MAX) {
        $errors['title'] = 'Title must be 3 to ' . ANNOUNCEMENT_TITLE_MAX . ' characters.';
    }

    $bodyLength = mb_strlen($data['body']);
    if ($bodyLength === 0) {
        $errors['body'] = 'Message is required.';
    } elseif ($bodyLength > ANNOUNCEMENT_BODY_MAX) {
        $errors['body'] = 'Message must be ' . ANNOUNCEMENT_BODY_MAX . ' characters or fewer.';
    }

    return [$data, $errors];
}
