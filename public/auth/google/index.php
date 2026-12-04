<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/app.php';
require_once dirname(__DIR__, 2) . '/includes/google-auth.php';

kb_start_session();

$clientId = trim((string) kb_app_env('GOOGLE_CLIENT_ID', ''));
$redirectUri = trim((string) kb_app_env('GOOGLE_REDIRECT_URI', ''));
$socialEnabled = strtolower((string) kb_app_env('SOCIAL_AUTH_ENABLED', 'false')) === 'true';

if (!$socialEnabled || $clientId === '' || $redirectUri === '' || !kb_google_auth_configured()) {
    header('Location: ' . kb_app_url('/login.php?social_error=google_not_configured'));
    exit;
}

kb_require_rate_limit('auth:google:start:' . kb_client_ip(), 20, 900, false);
kb_consume_rate_limit('auth:google:start:' . kb_client_ip(), 20, 900);

$state = bin2hex(random_bytes(16));
$_SESSION['google_oauth_state'] = $state;

$query = http_build_query([
    'client_id' => $clientId,
    'redirect_uri' => $redirectUri,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'access_type' => 'online',
    'prompt' => 'select_account',
]);

header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $query);
exit;
