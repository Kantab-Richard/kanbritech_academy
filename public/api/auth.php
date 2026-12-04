<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/app.php';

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

    kb_login_user($user);

    kb_json_response([
        'success' => true,
        'message' => 'Account created successfully.',
        'redirect' => kb_app_url('/'),
        'user' => $user,
    ], 201);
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
