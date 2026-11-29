<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();

$id = int_param($_GET, 'id') ?? 0;
$cert = find_certificate($id, (int) $user['id']);
if (!$cert) {
    // Someone else's certificate is a 403; a made-up ID is a 404.
    if (find_certificate($id, null)) {
        abort(403, 'You can only download your own certificates.');
    }
    abort(404, 'That certificate does not exist.');
}

output_certificate_pdf($cert);
