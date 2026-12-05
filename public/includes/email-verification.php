<?php
declare(strict_types=1);

function kb_email_verification_table(PDO $pdo): void
{
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
        $pdo->exec('CREATE TABLE IF NOT EXISTS email_verification_tokens (user_id INT PRIMARY KEY, token_hash CHAR(64) NOT NULL, expires_at DATETIME NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_email_verification_expiry (expires_at), CONSTRAINT fk_email_verification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    } else {
        $pdo->exec('CREATE TABLE IF NOT EXISTS email_verification_tokens (user_id INTEGER PRIMARY KEY, token_hash TEXT NOT NULL, expires_at TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_email_verification_expiry ON email_verification_tokens(expires_at)');
    }
}

function kb_disposable_email_domain(string $email): bool
{
    $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));
    $blocked = array_filter(array_map('trim', explode(',', (string) kb_app_env('DISPOSABLE_EMAIL_DOMAINS', 'merepost.com,mailinator.com,tempmail.com,10minutemail.com,guerrillamail.com,yopmail.com,throwawaymail.com,sharklasers.com,dispostable.com,trashmail.com'))));
    return in_array($domain, array_map('strtolower', $blocked), true);
}

function kb_smtp_send(string $to, string $subject, string $text): bool
{
    $host = trim((string) kb_app_env('SMTP_HOST', 'smtp.hostinger.com'));
    $port = (int) kb_app_env('SMTP_PORT', '465');
    $encryption = strtolower(trim((string) kb_app_env('SMTP_ENCRYPTION', 'ssl')));
    $username = trim((string) kb_app_env('SMTP_USERNAME', ''));
    $password = (string) kb_app_env('SMTP_PASSWORD', '');
    $from = trim((string) kb_app_env('MAIL_FROM_EMAIL', 'support@kanbritech.com'));
    $fromName = trim((string) kb_app_env('MAIL_FROM_NAME', 'Kanbritech Academy'));
    if ($username === '' || $password === '' || !filter_var($from, FILTER_VALIDATE_EMAIL) || !filter_var($to, FILTER_VALIDATE_EMAIL) || !in_array($encryption, ['ssl', 'tls'], true) || $port < 1 || $port > 65535) return false;
    $connectHost = ($encryption === 'ssl' ? 'ssl://' : '') . $host;
    $socket = @stream_socket_client($connectHost . ':' . $port, $errno, $error, 12, STREAM_CLIENT_CONNECT);
    if (!$socket) return false;
    stream_set_timeout($socket, 12);
    $read = static function () use ($socket): array {
        $lines = ''; do { $line = fgets($socket, 515); if ($line === false) return [0, '']; $lines .= $line; } while (isset($line[3]) && $line[3] === '-');
        return [(int) substr($line, 0, 3), $lines];
    };
    $command = static function (string $line, array $expected) use ($socket, $read): bool { fwrite($socket, $line . "\r\n"); [$code] = $read(); return in_array($code, $expected, true); };
    try {
        [$code] = $read(); if ($code !== 220) return false;
        if (!$command('EHLO kanbritech.com', [250])) return false;
        if ($encryption === 'tls') { if (!$command('STARTTLS', [220]) || !stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) return false; if (!$command('EHLO kanbritech.com', [250])) return false; }
        if (!$command('AUTH LOGIN', [334])) return false;
        fwrite($socket, base64_encode($username) . "\r\n"); [$code] = $read(); if ($code !== 334) return false;
        fwrite($socket, base64_encode($password) . "\r\n"); [$code] = $read(); if ($code !== 235) return false;
        if (!$command('MAIL FROM:<' . $from . '>', [250]) || !$command('RCPT TO:<' . $to . '>', [250, 251]) || !$command('DATA', [354])) return false;
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $safeName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $body = preg_replace('/(^|\r?\n)\./', '$1..', str_replace(["\r\n", "\r"], "\n", $text));
        $message = 'From: ' . $safeName . ' <' . $from . ">\r\nTo: " . $to . "\r\nSubject: " . $encodedSubject . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n" . str_replace("\n", "\r\n", (string) $body) . "\r\n.";
        fwrite($socket, $message . "\r\n"); [$code] = $read(); if ($code !== 250) return false;
        $command('QUIT', [221]); return true;
    } catch (Throwable) { return false; }
    finally { fclose($socket); }
}

function kb_send_email_verification(PDO $pdo, int $userId, string $email): bool
{
    kb_email_verification_table($pdo);
    $token = bin2hex(random_bytes(32));
    $expires = (new DateTimeImmutable('+24 hours', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    $statement = $pdo->prepare('REPLACE INTO email_verification_tokens (user_id, token_hash, expires_at) VALUES (:id, :hash, :expires)');
    $statement->execute(['id' => $userId, 'hash' => hash('sha256', $token), 'expires' => $expires]);
    $link = kb_app_url('/verify-email?token=' . rawurlencode($token));
    $sent = kb_smtp_send($email, 'Verify your Kanbritech Academy email', "Welcome to Kanbritech Academy.\n\nConfirm your email by opening this link within 24 hours:\n$link\n\nIf you did not create this account, you can ignore this message.");
    if (!$sent) { error_log('Email verification message could not be delivered for user ' . $userId); }
    return $sent;
}
