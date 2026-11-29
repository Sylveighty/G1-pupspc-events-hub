<?php
declare(strict_types=1);

/*
 * E-certificates (Sections 4.7 and 5.7). Certificates carry the organizing
 * org's name, logo and acronym prefix, e.g. EXPLICIT-2026-000123.
 */

/** Certificate number prefix: the org acronym, cut so the whole number fits VARCHAR(30). */
function certificate_prefix(string $acronym, int $year): string
{
    $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $acronym) ?? '') ?: 'CERT';
    return substr($clean, 0, 18) . '-' . $year . '-';
}

/**
 * Create a certificate for every checked-in, approved registration of a
 * completed event that does not have one yet. Returns the number created.
 */
function issue_certificates(int $eventId): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'SELECT ev.status, o.acronym FROM events ev JOIN organizations o ON o.id = ev.organization_id
             WHERE ev.id = ? FOR UPDATE'
        );
        $stmt->execute([$eventId]);
        $event = $stmt->fetch();
        if (!$event || $event['status'] !== 'completed') {
            $pdo->rollBack();
            return 0;
        }

        $stmt = $pdo->prepare(
            "SELECT r.id FROM registrations r
             LEFT JOIN certificates c ON c.registration_id = r.id
             WHERE r.event_id = ? AND r.status = 'approved' AND r.checked_in_at IS NOT NULL AND c.id IS NULL
             ORDER BY r.checked_in_at, r.id"
        );
        $stmt->execute([$eventId]);
        $registrationIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!$registrationIds) {
            $pdo->commit();
            return 0;
        }

        // Continue the org's sequence for this year. FOR UPDATE locks that index
        // range so a parallel issue for another event of the same org waits.
        $prefix = certificate_prefix($event['acronym'], (int) date('Y'));
        $stmt = $pdo->prepare(
            'SELECT certificate_no FROM certificates WHERE certificate_no LIKE ?
             ORDER BY certificate_no DESC LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([addcslashes($prefix, '%_\\') . '%']);
        $last = $stmt->fetchColumn();
        $next = $last ? (int) substr((string) $last, strlen($prefix)) + 1 : 1;

        $insert = $pdo->prepare('INSERT INTO certificates (registration_id, certificate_no) VALUES (?, ?)');
        foreach ($registrationIds as $registrationId) {
            $insert->execute([(int) $registrationId, $prefix . str_pad((string) $next++, 6, '0', STR_PAD_LEFT)]);
        }
        $pdo->commit();
        return count($registrationIds);
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}

/**
 * One certificate with everything the PDF needs. $userId limits it to the
 * owner (student download); null skips that check (admin download, which the
 * caller must scope with can_manage_org()).
 */
function find_certificate(int $certificateId, ?int $userId): ?array
{
    $sql = 'SELECT c.id, c.certificate_no, c.issued_at, r.user_id, r.event_id,
                   u.full_name, ev.title, ev.start_at, ev.end_at, ev.organization_id,
                   v.name AS venue, o.acronym, o.full_name AS org_name, o.logo_path
            FROM certificates c
            JOIN registrations r ON r.id = c.registration_id
            JOIN users u ON u.id = r.user_id
            JOIN events ev ON ev.id = r.event_id
            JOIN venues v ON v.id = ev.venue_id
            JOIN organizations o ON o.id = ev.organization_id
            WHERE c.id = ?';
    $params = [$certificateId];
    if ($userId !== null) {
        $sql .= ' AND r.user_id = ?';
        $params[] = $userId;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch() ?: null;
}

/** UTF-8 to the Windows-1252 encoding FPDF's built-in fonts use. */
function pdf_text(string $text): string
{
    return mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
}

/**
 * Prepare the org logo for FPDF, which cannot read WEBP or PNG transparency.
 * With GD available, the image is flattened onto white and saved as a
 * temporary JPEG. Returns a file path or null when no usable logo exists.
 */
function pdf_logo_file(?string $logoPath): ?string
{
    if (!$logoPath) {
        return null;
    }
    $full = APP_ROOT . '/' . $logoPath;
    if (!is_file($full)) {
        return null;
    }
    if (function_exists('imagecreatefromstring')) {
        $data = file_get_contents($full);
        $src = $data !== false ? @imagecreatefromstring($data) : false;
        if ($src === false) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $flat = imagecreatetruecolor($w, $h);
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $src, 0, 0, 0, 0, $w, $h);
        $tmp = tempnam(sys_get_temp_dir(), 'logo');
        imagejpeg($flat, $tmp, 90);
        return $tmp;
    }
    // Without GD only JPEG is safe to hand to FPDF.
    return str_ends_with($logoPath, '.jpg') ? $full : null;
}

/** Send the certificate PDF to the browser and stop. */
function output_certificate_pdf(array $cert): void
{
    require_once APP_ROOT . '/lib/fpdf/fpdf.php';

    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->SetTitle(pdf_text('Certificate ' . $cert['certificate_no']));
    $pdf->SetAuthor(pdf_text($cert['org_name']));
    $pdf->SetCreator(pdf_text(APP_NAME));
    $pdf->SetAutoPageBreak(false);
    $pdf->SetMargins(25, 20, 25);
    $pdf->AddPage();

    // Border
    $pdf->SetDrawColor(123, 30, 43);
    $pdf->SetLineWidth(1.2);
    $pdf->Rect(10, 10, 277, 190);
    $pdf->SetLineWidth(0.3);
    $pdf->Rect(14, 14, 269, 182);

    // Without a logo the text block moves down to stay vertically centered.
    $y = 42;
    $logo = pdf_logo_file($cert['logo_path']);
    if ($logo !== null) {
        $y = 24;
        try {
            $pdf->Image($logo, 133.5, $y, 30, 0, 'JPG');
            $y += 34;
        } catch (Throwable $ex) {
            error_log('Certificate logo skipped: ' . $ex->getMessage());
        }
        if ($logo !== APP_ROOT . '/' . $cert['logo_path']) {
            @unlink($logo);
        }
    }

    // One centered line; long text is shrunk (down to 60%) instead of wrapping into the next line.
    $center = static function (float $y, string $font, string $style, float $size, string $text, float $h = 10) use ($pdf): void {
        $encoded = pdf_text($text);
        $fitted = $size;
        $pdf->SetFont($font, $style, $fitted);
        while ($pdf->GetStringWidth($encoded) > 247 && $fitted > $size * 0.6) {
            $fitted -= 0.5;
            $pdf->SetFont($font, $style, $fitted);
        }
        $pdf->SetXY(25, $y);
        if ($pdf->GetStringWidth($encoded) > 247) {
            $pdf->MultiCell(247, $h * 0.6, $encoded, 0, 'C');
        } else {
            $pdf->Cell(247, $h, $encoded, 0, 0, 'C');
        }
    };

    $pdf->SetTextColor(31, 27, 26);
    $center($y, 'Helvetica', 'B', 14, $cert['org_name'], 7);
    $pdf->SetTextColor(123, 30, 43);
    $center($y + 14, 'Times', 'B', 34, 'Certificate of Attendance', 14);
    $pdf->SetTextColor(31, 27, 26);
    $center($y + 34, 'Helvetica', '', 13, 'This certifies that', 8);
    $center($y + 45, 'Times', 'B', 30, $cert['full_name'], 13);
    $pdf->SetDrawColor(201, 194, 187);
    $pdf->Line(70, $y + 60, 227, $y + 60);
    $center($y + 66, 'Helvetica', '', 13, 'attended', 8);
    $center($y + 76, 'Helvetica', 'B', 17, $cert['title'], 8);
    $start = strtotime($cert['start_at']);
    $center($y + 96, 'Helvetica', '', 12, 'held on ' . date('F j, Y', $start) . ' at ' . $cert['venue'] . '.', 7);

    $pdf->SetFont('Helvetica', '', 9);
    $pdf->SetTextColor(93, 86, 83);
    $pdf->SetXY(25, 182);
    $pdf->Cell(123, 6, pdf_text('Certificate No. ' . $cert['certificate_no']), 0, 0, 'L');
    $pdf->Cell(124, 6, pdf_text('Issued ' . date('F j, Y', strtotime($cert['issued_at'])) . ' via ' . APP_NAME), 0, 0, 'R');

    $filename = $cert['certificate_no'] . '.pdf';
    $pdf->Output('D', $filename);
    exit;
}
