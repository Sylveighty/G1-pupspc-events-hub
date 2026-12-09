<?php
/**
 * "Add to calendar": the event as an iCalendar (.ics) file. Phones and
 * calendar apps open it and offer to save the event, with a reminder one
 * hour before. No email or cron is needed, so it works on free hosting.
 */
require __DIR__ . '/includes/bootstrap.php';

$id = int_param($_GET, 'id');
$event = $id ? find_public_event($id) : null;
if (!$event) {
    abort(404, 'That event does not exist or is not available.');
}

/** Escape a TEXT value (RFC 5545 section 3.3.11). */
function ics_text(string $value): string
{
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $value);
}

/** Fold a content line at 75 octets without splitting a UTF-8 character (RFC 5545 section 3.1). */
function ics_line(string $line): string
{
    $out = '';
    $limit = 75;
    while (strlen($line) > $limit) {
        $cut = $limit;
        // Step back to the start of a UTF-8 character.
        while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
            $cut--;
        }
        $out .= substr($line, 0, $cut) . "\r\n ";
        $line = substr($line, $cut);
        $limit = 74; // continuation lines start with a space
    }
    return $out . $line . "\r\n";
}

/** A local DATETIME from the database as UTC, e.g. 20261209T020000Z. */
function ics_utc(string $value): string
{
    return (new DateTimeImmutable($value, new DateTimeZone(APP_TIMEZONE)))
        ->setTimezone(new DateTimeZone('UTC'))
        ->format('Ymd\THis\Z');
}

// Host for the event link and UID. Only hostname characters are kept.
$host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')) ?: 'localhost';
$eventUrl = (is_https() ? 'https' : 'http') . '://' . $host . url('event.php?id=' . $event['id']);
$location = $event['venue'] . ($event['venue_location'] ? ', ' . $event['venue_location'] : '');
$description = $event['acronym'] . ' event. Details and your registration: ' . $eventUrl;

$lines = [
    'BEGIN:VCALENDAR',
    'VERSION:2.0',
    'PRODID:-//' . ics_text(APP_NAME) . '//Events//EN',
    'CALSCALE:GREGORIAN',
    'METHOD:PUBLISH',
    'BEGIN:VEVENT',
    'UID:event-' . (int) $event['id'] . '@' . strtolower(explode(':', $host)[0]),
    'DTSTAMP:' . gmdate('Ymd\THis\Z'),
    'DTSTART:' . ics_utc($event['start_at']),
    'DTEND:' . ics_utc($event['end_at']),
    'SUMMARY:' . ics_text($event['title']),
    'LOCATION:' . ics_text($location),
    'DESCRIPTION:' . ics_text($description),
    'URL:' . $eventUrl,
    'STATUS:' . ($event['status'] === 'cancelled' ? 'CANCELLED' : 'CONFIRMED'),
    'BEGIN:VALARM',
    'ACTION:DISPLAY',
    'DESCRIPTION:' . ics_text($event['title']),
    'TRIGGER:-PT1H',
    'END:VALARM',
    'END:VEVENT',
    'END:VCALENDAR',
];

$filename = (slugify($event['title']) ?: 'event') . '.ics';
header('Content-Type: text/calendar; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');
echo implode('', array_map('ics_line', $lines));
