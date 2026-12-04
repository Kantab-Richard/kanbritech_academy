<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';

$token = (string) ($_POST['_csrf'] ?? $_GET['token'] ?? '');

if (!kb_validate_csrf_token($token)) {
    http_response_code(419);
    echo 'Invalid logout token.';
    exit;
}

kb_logout_user();
header('Location: ' . kb_app_url('/'));
exit;
