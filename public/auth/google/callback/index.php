<?php
declare(strict_types=1);

require dirname(__DIR__, 3) . '/includes/app.php';
require_once dirname(__DIR__, 3) . '/includes/google-auth.php';
require_once dirname(__DIR__, 3) . '/includes/email-verification.php';
require_once dirname(__DIR__, 3) . '/includes/account-status.php';

kb_start_session();

$expectedState = (string) ($_SESSION['google_oauth_state'] ?? '');
unset($_SESSION['google_oauth_state']);

$state = (string) ($_GET['state'] ?? '');
$code = (string) ($_GET['code'] ?? '');
$error = (string) ($_GET['error'] ?? '');

if ($error !== '') {
    header('Location: ' . kb_app_url('/login.php?social_error=google_access_denied'));
    exit;
}

if ($expectedState === '' || $state === '' || !hash_equals($expectedState, $state)) {
    header('Location: ' . kb_app_url('/login.php?social_error=google_invalid_state'));
    exit;
}

if ($code === '') {
    header('Location: ' . kb_app_url('/login.php?social_error=google_missing_code'));
    exit;
}

$clientId = trim((string) kb_app_env('GOOGLE_CLIENT_ID', ''));
$clientSecret = trim((string) kb_app_env('GOOGLE_CLIENT_SECRET', ''));
$redirectUri = trim((string) kb_app_env('GOOGLE_REDIRECT_URI', ''));

if ($clientId === '' || $clientSecret === '' || $redirectUri === '' || !kb_google_auth_configured()) {
    header('Location: ' . kb_app_url('/login.php?social_error=google_not_configured'));
    exit;
}

kb_require_rate_limit('auth:google:callback:' . kb_client_ip(), 30, 900, false);
kb_consume_rate_limit('auth:google:callback:' . kb_client_ip(), 30, 900);

try {
    $tokenResponse = kb_http_request(
        'https://oauth2.googleapis.com/token',
        'POST',
        [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ],
        [
            'Accept: application/json',
        ]
    );

    $tokenPayload = json_decode((string) $tokenResponse['body'], true);
    $accessToken = is_array($tokenPayload) ? (string) ($tokenPayload['access_token'] ?? '') : '';

    if ((int) ($tokenResponse['status'] ?? 0) >= 400 || $accessToken === '') {
        header('Location: ' . kb_app_url('/login.php?social_error=google_token_exchange_failed'));
        exit;
    }

    $profileResponse = kb_http_request(
        'https://www.googleapis.com/oauth2/v2/userinfo',
        'GET',
        null,
        [
            'Accept: application/json',
            'Authorization: Bearer ' . $accessToken,
        ]
    );

    $profile = json_decode((string) $profileResponse['body'], true);

    if ((int) ($profileResponse['status'] ?? 0) >= 400 || !is_array($profile)) {
        header('Location: ' . kb_app_url('/login.php?social_error=google_profile_fetch_failed'));
        exit;
    }

    $email = strtolower(trim((string) ($profile['email'] ?? '')));
    $name = trim((string) ($profile['name'] ?? 'Google User'));
    $emailVerified = (bool) ($profile['verified_email'] ?? false);

    if ($email === '' || !$emailVerified) {
        header('Location: ' . kb_app_url('/login.php?social_error=google_email_not_verified'));
        exit;
    }
    if (kb_disposable_email_domain($email)) {
        header('Location: ' . kb_app_url('/login.php?social_error=disposable_email'));
        exit;
    }

    $pdo = kb_database_connection();
    $select = $pdo->prepare(
        'SELECT id, name, email, role, created_at
         FROM users
         WHERE email = :email
         LIMIT 1'
    );
    $select->execute(['email' => $email]);
    $user = $select->fetch();

    if (!is_array($user)) {
        $insert = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role)
             VALUES (:name, :email, :password_hash, :role)'
        );
        $insert->execute([
            'name' => $name !== '' ? $name : 'Google User',
            'email' => $email,
            'password_hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT),
            'role' => 'student',
        ]);

        $select->execute(['email' => $email]);
        $user = $select->fetch();
    }

    if (kb_account_is_suspended($pdo, (int) $user['id'])) {
        header('Location: ' . kb_app_url('/login.php?social_error=account_suspended'));
        exit;
    }

    kb_email_verification_table($pdo);
    $verifiedPending = $pdo->prepare('DELETE FROM email_verification_tokens WHERE user_id = :id');
    $verifiedPending->execute(['id' => (int) $user['id']]);

    if (!is_array($user)) {
        header('Location: ' . kb_app_url('/login.php?social_error=google_account_create_failed'));
        exit;
    }

    kb_login_user($user);
    header('Location: ' . kb_app_url(($user['role'] ?? '') === 'admin' ? '/admin/' : '/user_dashboard'));
    exit;
} catch (Throwable) {
    header('Location: ' . kb_app_url('/login.php?social_error=google_request_failed'));
    exit;
}
