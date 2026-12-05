<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/app.php';
require_once dirname(__DIR__) . '/includes/email-verification.php';
require_once dirname(__DIR__) . '/includes/account-status.php';

kb_start_session();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$action = strtolower((string) ($_GET['action'] ?? ($_POST['action'] ?? 'status')));

if ($method === 'GET' && $action === 'status') {
    kb_json_response([
        'success' => true,
        'authenticated' => kb_current_user() !== null,
        'user' => kb_current_user(),
        'csrf_token' => kb_csrf_token(),
    ]);
}

if ($method !== 'POST') {
    kb_json_response([
        'success' => false,
        'message' => 'Unsupported request method.',
    ], 405);
}

$input = kb_request_input();
kb_require_csrf(isset($input['_csrf']) ? (string) $input['_csrf'] : null, true);

if ($action === 'register') {
    kb_require_rate_limit('auth:register:' . kb_client_ip(), 8, 900, true);
    kb_consume_rate_limit('auth:register:' . kb_client_ip(), 8, 900);
    $name = trim((string) ($input['name'] ?? ''));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $password = (string) ($input['password'] ?? '');
    $confirmPassword = (string) ($input['confirm_password'] ?? '');

    if ($name === '' || mb_strlen($name) < 2) {
        kb_json_response([
            'success' => false,
            'message' => 'Please enter your full name.',
        ], 422);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        kb_json_response([
            'success' => false,
            'message' => 'Please enter a valid email address.',
        ], 422);
    }
    if (kb_disposable_email_domain($email)) kb_json_response(['success' => false, 'message' => 'Please use a permanent email address. Temporary email providers are not accepted.'], 422);

    if (strlen($password) < 8) {
        kb_json_response([
            'success' => false,
            'message' => 'Password must be at least 8 characters long.',
        ], 422);
    }

    if ($password !== $confirmPassword) {
        kb_json_response([
            'success' => false,
            'message' => 'Passwords do not match.',
        ], 422);
    }

    $pdo = kb_database_connection();
    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $check->execute(['email' => $email]);

    if ($check->fetch()) {
        kb_json_response([
            'success' => false,
            'message' => 'An account already exists with that email address.',
        ], 409);
    }

    $insert = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role)
         VALUES (:name, :email, :password_hash, :role)'
    );
    $insert->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => 'student',
    ]);

    $userId = (int) $pdo->lastInsertId();
    $user = [
        'id' => $userId,
        'name' => $name,
        'email' => $email,
        'role' => 'student',
    ];

    if (!kb_send_email_verification($pdo, $userId, $email)) {
        kb_json_response(['success' => false, 'message' => 'Your account is pending email confirmation, but we could not send the verification message. Please try again later or contact support@kanbritech.com.'], 503);
    }
    kb_json_response([
        'success' => true,
        'message' => 'Account created. Check your inbox and confirm your email before signing in.',
    ], 201);
}

if ($action === 'verify') {
    $token = (string) ($input['token'] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/D', $token)) kb_json_response(['success' => false, 'message' => 'This verification link is invalid or expired. Request a new one.'], 400);
    $pdo = kb_database_connection(); kb_email_verification_table($pdo);
    $select = $pdo->prepare('SELECT user_id FROM email_verification_tokens WHERE token_hash = :hash AND expires_at > :now LIMIT 1');
    $select->execute(['hash' => hash('sha256', $token), 'now' => gmdate('Y-m-d H:i:s')]);
    $row = $select->fetch();
    if (!is_array($row)) kb_json_response(['success' => false, 'message' => 'This verification link is invalid or expired. Request a new one.'], 400);
    $delete = $pdo->prepare('DELETE FROM email_verification_tokens WHERE user_id = :id AND token_hash = :hash');
    $delete->execute(['id' => (int) $row['user_id'], 'hash' => hash('sha256', $token)]);
    kb_json_response(['success' => true, 'message' => 'Email confirmed. You can now sign in.', 'redirect' => kb_app_url('/login?verified=1')]);
}

if ($action === 'resend-verification') {
    kb_require_rate_limit('auth:verify-resend:' . kb_client_ip(), 5, 900, true); kb_consume_rate_limit('auth:verify-resend:' . kb_client_ip(), 5, 900);
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) kb_json_response(['success' => false, 'message' => 'Enter a valid email address.'], 422);
    $pdo = kb_database_connection(); kb_email_verification_table($pdo);
    $find = $pdo->prepare('SELECT u.id, u.email FROM users u INNER JOIN email_verification_tokens v ON v.user_id = u.id WHERE u.email = :email LIMIT 1');
    $find->execute(['email' => $email, 'now' => gmdate('Y-m-d H:i:s')]); $pending = $find->fetch();
    if (is_array($pending)) kb_send_email_verification($pdo, (int) $pending['id'], (string) $pending['email']);
    kb_json_response(['success' => true, 'message' => 'If that account needs verification, a new message has been sent.']);
}

if ($action === 'login') {
    kb_require_rate_limit('auth:login:' . kb_client_ip(), 10, 900, true);
    kb_consume_rate_limit('auth:login:' . kb_client_ip(), 10, 900);
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $password = (string) ($input['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        kb_json_response([
            'success' => false,
            'message' => 'Enter your email and password to continue.',
        ], 422);
    }

    $statement = kb_database_connection()->prepare(
        'SELECT id, name, email, role, password_hash
         FROM users
         WHERE email = :email
         LIMIT 1'
    );
    $statement->execute(['email' => $email]);
    $user = $statement->fetch();

    if (!is_array($user) || !password_verify($password, (string) $user['password_hash'])) {
        kb_json_response([
            'success' => false,
            'message' => 'Invalid email or password.',
        ], 401);
    }

    if (kb_account_is_suspended(kb_database_connection(), (int) $user['id'])) kb_json_response(['success' => false, 'message' => 'This account is suspended. Contact support if you believe this is a mistake.'], 403);

    kb_email_verification_table(kb_database_connection());
    $pending = kb_database_connection()->prepare('SELECT 1 FROM email_verification_tokens WHERE user_id = :id LIMIT 1');
    $pending->execute(['id' => (int) $user['id']]);
    if ($pending->fetchColumn()) kb_json_response(['success' => false, 'message' => 'Please confirm your email address before signing in. Check your inbox for the verification link.'], 403);

    kb_login_user($user);

    kb_json_response([
        'success' => true,
        'message' => 'Login successful.',
        'redirect' => kb_app_url('/admin/'),
        'user' => [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
        ],
    ]);
}

if ($action === 'logout') {
    kb_logout_user();

    kb_json_response([
        'success' => true,
        'message' => 'You have been signed out.',
        'redirect' => kb_app_url('/'),
    ]);
}

kb_json_response([
    'success' => false,
    'message' => 'Unknown auth action.',
], 404);
