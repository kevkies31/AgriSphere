<?php

/**
 * AgriSphere Connect - logout.
 *
 * POST only and CSRF-protected so a link or third-party page cannot end
 * a session. Destroys the session and returns to the sign-in page.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Logout requires the sign-out button.');
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    flash('error', 'Session expired. Sign out again from the dashboard.');
    redirect('dashboard.php');
}

logout_user();

header('Location: ' . app_url('index.php') . '?logged_out=1');
exit;
