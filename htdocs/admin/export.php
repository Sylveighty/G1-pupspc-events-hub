<?php
require __DIR__ . '/../includes/bootstrap.php';

require_admin();
$event = admin_event_from_request();
if (!$event) {
    redirect('admin/registrations.php');
}

$stmt = db()->prepare(
    'SELECT u.full_name, u.student_no, u.email, u.course_section, r.status, r.ticket_code, r.registered_at, r.checked_in_at
     FROM registrations r JOIN users u ON u.id = r.user_id
     WHERE r.event_id = ?
     ORDER BY u.full_name'
);
$stmt->execute([(int) $event['id']]);

/** Stop spreadsheet apps from running a value as a formula (CSV injection). */
function csv_safe(?string $value): string
{
    $value = (string) $value;
    return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
}

$filename = 'participants-' . (slugify($event['title']) ?: 'event') . '-' . date('Ymd') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
// UTF-8 byte order mark so Excel shows names with accents correctly.
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['Full name', 'Student number', 'Email', 'Course and section', 'Status', 'Attended', 'Ticket code', 'Registered at', 'Checked in at'], ',', '"', '');
while ($row = $stmt->fetch()) {
    fputcsv($out, [
        csv_safe($row['full_name']),
        csv_safe($row['student_no']),
        csv_safe($row['email']),
        csv_safe($row['course_section']),
        $row['status'],
        $row['checked_in_at'] ? 'Yes' : 'No',
        $row['ticket_code'],
        $row['registered_at'],
        $row['checked_in_at'] ?? '',
    ], ',', '"', '');
}
fclose($out);
