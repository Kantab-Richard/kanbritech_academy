<?php
declare(strict_types=1);

function kb_google_auth_configured(): bool
{
    if (strtolower((string) kb_app_env('SOCIAL_AUTH_ENABLED', 'false')) !== 'true') return false;
    if (trim((string) kb_app_env('GOOGLE_CLIENT_ID', '')) === '' || trim((string) kb_app_env('GOOGLE_CLIENT_SECRET', '')) === '') return false;
    $redirectUri = trim((string) kb_app_env('GOOGLE_REDIRECT_URI', ''));
    if ($redirectUri === '' || !hash_equals(kb_app_url('/auth/google/callback/'), $redirectUri)) return false;
    $parts = parse_url($redirectUri);
    return is_array($parts)
        && in_array($parts['scheme'] ?? '', kb_is_production() ? ['https'] : ['http', 'https'], true)
        && !empty($parts['host'])
        && !isset($parts['user'])
        && !isset($parts['pass'])
        && !isset($parts['query'])
        && !isset($parts['fragment']);
}
