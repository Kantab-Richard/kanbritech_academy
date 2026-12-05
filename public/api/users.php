<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/app.php';
require_once dirname(__DIR__) . '/includes/account-status.php';

kb_start_session();

$currentUser = kb_require_admin_user(true);
$pdo = kb_database_connection();
kb_account_status_schema($pdo);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$input = kb_request_input();

if (!function_exists('kb_users_list')) {
    function kb_users_list(PDO $pdo): array
    {
        $statement = $pdo->query(
            'SELECT u.id, u.name, u.email, u.role, u.created_at, s.created_at AS suspended_at
             FROM users u LEFT JOIN account_suspensions s ON s.user_id = u.id
             ORDER BY created_at DESC, id DESC'
        );

        return $statement->fetchAll() ?: [];
    }
}

if (!function_exists('kb_users_stats')) {
    function kb_users_stats(PDO $pdo): array
    {
        $users = kb_users_list($pdo);
        $totalUsers = count($users);
        $adminUsers = 0;
        $studentUsers = 0;

        foreach ($users as $user) {
            $role = strtolower((string) ($user['role'] ?? 'student'));

            if ($role === 'admin') {
                $adminUsers++;
            } else {
                $studentUsers++;
            }
        }

        $coursesCount = (int) ($pdo->query('SELECT COUNT(*) AS aggregate FROM courses')->fetch()['aggregate'] ?? 0);
        $categoriesCount = (int) ($pdo->query('SELECT COUNT(*) AS aggregate FROM course_categories')->fetch()['aggregate'] ?? 0);

        return [
            'total_users' => $totalUsers,
            'admin_users' => $adminUsers,
            'student_users' => $studentUsers,
            'courses_count' => $coursesCount,
            'categories_count' => $categoriesCount,
        ];
    }
}

if ($method === 'GET') {
    if (strtolower((string) ($_GET['action'] ?? '')) === 'profile') {
        kb_json_response([
            'success' => true,
            'data' => [
                'profile' => [
                    'id' => (int) ($currentUser['id'] ?? 0),
                    'name' => (string) ($currentUser['name'] ?? ''),
                    'email' => (string) ($currentUser['email'] ?? ''),
                    'role' => (string) ($currentUser['role'] ?? 'admin'),
                ],
            ],
        ]);
    }

    kb_json_response([
        'success' => true,
        'data' => [
            'users' => kb_users_list($pdo),
            'stats' => kb_users_stats($pdo),
        ],
    ]);
}

if ($method !== 'POST') {
    kb_json_response([
        'success' => false,
        'message' => 'Unsupported request method.',
    ], 405);
}

kb_require_csrf(isset($input['_csrf']) ? (string) $input['_csrf'] : null, true);
kb_require_rate_limit('admin:users:' . (int) $currentUser['id'] . ':' . kb_client_ip(), 120, 300, true);
kb_consume_rate_limit('admin:users:' . (int) $currentUser['id'] . ':' . kb_client_ip(), 120, 300);

$action = strtolower((string) ($input['action'] ?? ''));
$userId = max(0, (int) ($input['user_id'] ?? 0));
if (in_array($action, ['update_profile', 'update_role', 'suspend', 'restore', 'delete'], true)) {
    $auditUserId = $action === 'update_profile' ? (int) $currentUser['id'] : $userId;
    $auditRead = 0;
    $securityChange = $action === 'update_profile' && (string) ($input['new_password'] ?? '') !== '';
    kb_audit_watch('database', 'users.' . $action, 'users/' . $auditUserId, static function () use ($pdo, $auditUserId, $securityChange, &$auditRead): ?array {
        $record = kb_audit_row($pdo, 'users', 'id', $auditUserId);
        if ($record && $securityChange) $record['security_change'] = $auditRead++ > 0 ? 'Password updated' : null;
        return $record;
    });
}

if ($action === 'update_profile') {
    $name = trim((string) ($input['name'] ?? ''));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $currentPassword = (string) ($input['current_password'] ?? '');
    $newPassword = (string) ($input['new_password'] ?? '');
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

    $existingEmail = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1');
    $existingEmail->execute([
        'email' => $email,
        'id' => (int) $currentUser['id'],
    ]);

    if ($existingEmail->fetch()) {
        kb_json_response([
            'success' => false,
            'message' => 'That email address is already in use by another account.',
        ], 409);
    }

    $currentRecordStatement = $pdo->prepare(
        'SELECT id, password_hash
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $currentRecordStatement->execute(['id' => (int) $currentUser['id']]);
    $currentRecord = $currentRecordStatement->fetch();

    if (!is_array($currentRecord)) {
        kb_json_response([
            'success' => false,
            'message' => 'Your account could not be found.',
        ], 404);
    }

    $updatePassword = $newPassword !== '' || $confirmPassword !== '';

    if ($updatePassword) {
        if ($currentPassword === '' || !password_verify($currentPassword, (string) $currentRecord['password_hash'])) {
            kb_json_response([
                'success' => false,
                'message' => 'Your current password is required to set a new password.',
            ], 422);
        }

        if (strlen($newPassword) < 8) {
            kb_json_response([
                'success' => false,
                'message' => 'New password must be at least 8 characters long.',
            ], 422);
        }

        if ($newPassword !== $confirmPassword) {
            kb_json_response([
                'success' => false,
                'message' => 'New password and confirm password do not match.',
            ], 422);
        }
    }

    if ($updatePassword) {
        $update = $pdo->prepare(
            'UPDATE users
             SET name = :name, email = :email, password_hash = :password_hash
             WHERE id = :id'
        );
        $update->execute([
            'id' => (int) $currentUser['id'],
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
        ]);
    } else {
        $update = $pdo->prepare(
            'UPDATE users
             SET name = :name, email = :email
             WHERE id = :id'
        );
        $update->execute([
            'id' => (int) $currentUser['id'],
            'name' => $name,
            'email' => $email,
        ]);
    }

    $_SESSION['user_id'] = (int) $currentUser['id'];

    kb_json_response([
        'success' => true,
        'message' => $updatePassword ? 'Profile and password updated successfully.' : 'Profile updated successfully.',
        'data' => [
            'profile' => [
                'id' => (int) $currentUser['id'],
                'name' => $name,
                'email' => $email,
                'role' => (string) ($currentUser['role'] ?? 'admin'),
            ],
        ],
    ]);
}

if ($action === 'update_role') {
    $role = strtolower(trim((string) ($input['role'] ?? 'student')));

    if ($userId <= 0 || !in_array($role, ['admin', 'student'], true)) {
        kb_json_response([
            'success' => false,
            'message' => 'Valid user id and role are required.',
        ], 422);
    }

    $statement = $pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $userId]);

    if (!$statement->fetch()) {
        kb_json_response([
            'success' => false,
            'message' => 'User not found.',
        ], 404);
    }

    $update = $pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
    $update->execute([
        'id' => $userId,
        'role' => $role,
    ]);

    kb_json_response([
        'success' => true,
        'message' => 'User role updated successfully.',
        'data' => [
            'users' => kb_users_list($pdo),
            'stats' => kb_users_stats($pdo),
        ],
    ]);
}

if ($action === 'delete') {
    if ($userId <= 0) {
        kb_json_response([
            'success' => false,
            'message' => 'User id is required.',
        ], 422);
    }

    if ($userId === (int) ($currentUser['id'] ?? 0)) {
        kb_json_response([
            'success' => false,
            'message' => 'You cannot delete the currently signed-in admin.',
        ], 422);
    }

    $statement = $pdo->prepare('SELECT id, role FROM users WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $userId]);

    $target = $statement->fetch();
    if (!$target) {
        kb_json_response([
            'success' => false,
            'message' => 'User not found.',
        ], 404);
    }

    if ($target['role'] === 'admin') {
        $admins = (int) $pdo->query("SELECT COUNT(*) FROM users u WHERE u.role = 'admin' AND NOT EXISTS (SELECT 1 FROM account_suspensions s WHERE s.user_id = u.id)")->fetchColumn();
        if ($admins <= 1) kb_json_response(['success' => false, 'message' => 'You cannot delete the last active administrator account.'], 409);
    }

    kb_delete_user_learning_data($userId);
    $delete = $pdo->prepare('DELETE FROM users WHERE id = :id');
    $delete->execute(['id' => $userId]);

    kb_json_response([
        'success' => true,
        'message' => 'User deleted successfully.',
        'data' => [
            'users' => kb_users_list($pdo),
            'stats' => kb_users_stats($pdo),
        ],
    ]);
}

if ($action === 'suspend' || $action === 'restore') {
    if ($userId <= 0) kb_json_response(['success' => false, 'message' => 'User id is required.'], 422);
    if ($userId === (int) ($currentUser['id'] ?? 0)) kb_json_response(['success' => false, 'message' => 'You cannot suspend your own administrator account.'], 422);
    $targetQuery = $pdo->prepare('SELECT id, role FROM users WHERE id = :id LIMIT 1');
    $targetQuery->execute(['id' => $userId]); $target = $targetQuery->fetch();
    if (!$target) kb_json_response(['success' => false, 'message' => 'User not found.'], 404);
    if ($action === 'suspend' && $target['role'] === 'admin') {
        $activeAdmins = (int) $pdo->query("SELECT COUNT(*) FROM users u WHERE u.role = 'admin' AND NOT EXISTS (SELECT 1 FROM account_suspensions s WHERE s.user_id = u.id)")->fetchColumn();
        if ($activeAdmins <= 1) kb_json_response(['success' => false, 'message' => 'You cannot suspend the last active administrator.'], 409);
    }
    if ($action === 'suspend') {
        $reason = trim((string) ($input['reason'] ?? ''));
        if (mb_strlen($reason) > 500) kb_json_response(['success' => false, 'message' => 'Suspension reason must be 500 characters or fewer.'], 422);
        $change = $pdo->prepare('REPLACE INTO account_suspensions (user_id, suspended_by, reason) VALUES (:user_id, :admin_id, :reason)');
        $change->execute(['user_id' => $userId, 'admin_id' => (int) $currentUser['id'], 'reason' => $reason]);
        $message = 'Account suspended. The user will be signed out and cannot sign in.';
    } else {
        $change = $pdo->prepare('DELETE FROM account_suspensions WHERE user_id = :user_id'); $change->execute(['user_id' => $userId]);
        $message = 'Account restored. The user can sign in again.';
    }
    kb_json_response(['success' => true, 'message' => $message, 'data' => ['users' => kb_users_list($pdo), 'stats' => kb_users_stats($pdo)]]);
}

kb_json_response([
    'success' => false,
    'message' => 'Unknown action.',
], 422);
