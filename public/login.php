<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/google-auth.php';

header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$currentUser = kb_current_user();
$googleAuthUrl = kb_app_url('/auth/google/');
$googleAuthEnabled = kb_google_auth_configured();

if ($currentUser !== null) {
    header('Location: ' . kb_app_url(($currentUser['role'] ?? '') === 'admin' ? '/admin/' : '/user_dashboard'));
    exit;
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>try{if(localStorage.getItem('kb-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script>
    <title>Kanbritech Learn | Login</title>
    <?php require __DIR__ . '/Views/components/analytics.php'; ?>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(kb_brand_icon_url(), ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/auth.css">
</head>
<body class="auth-page">
    <div class="auth-scene">
        <span class="shape shape-ring shape-top"></span>
        <span class="shape shape-blob shape-right"></span>
        <span class="shape shape-ribbon shape-left"></span>
        <span class="shape shape-wave shape-bottom"></span>
        <span class="shape shape-dash shape-mid"></span>

        <div class="auth-stage">
            <button class="auth-theme-toggle" type="button" data-theme-toggle aria-label="Toggle light and dark theme" title="Toggle light and dark theme"><span aria-hidden="true">◐</span><span>Theme</span></button>
            <section class="auth-shell">
                <div class="shape accent accent-left"></div>
                <div class="shape accent accent-center"></div>
                <div class="shape accent accent-right"></div>

                <article class="auth-card reveal-card">
                    <div class="auth-brand"><?= htmlspecialchars((string) kb_app_env('APP_NAME', 'Kanbritech Learn'), ENT_QUOTES, 'UTF-8'); ?></div>
                    <h1>Login</h1>

                    <div class="auth-message" data-auth-message hidden></div>
                    <?php if (isset($_GET['social_error'])): ?>
                        <div class="auth-message auth-message-error" data-server-auth-message>
                            <?php
                            $socialError = (string) $_GET['social_error'];
                            $socialMessages = [
                                'google_not_configured' => 'Google sign-in is not configured correctly yet.',
                                'google_invalid_state' => 'Google sign-in session expired. Please try again.',
                                'google_missing_code' => 'Google did not return an authorization code.',
                                'google_access_denied' => 'Google sign-in was cancelled.',
                                'google_token_exchange_failed' => 'Google token exchange failed. Check the redirect URI and client credentials.',
                                'google_profile_fetch_failed' => 'We could not read your Google profile.',
                                'google_email_not_verified' => 'Your Google account email must be verified before signing in.',
                                'disposable_email' => 'Temporary email providers are not accepted. Use a permanent email address.',
                                'google_account_create_failed' => 'We could not create your account from Google sign-in.',
                                'google_request_failed' => 'Google sign-in request failed. Please try again.',
                            ];
                            echo htmlspecialchars($socialMessages[$socialError] ?? 'Google sign-in failed.', ENT_QUOTES, 'UTF-8');
                            ?>
                        </div>
                    <?php endif; ?>

                    <form
                        class="auth-form"
                        data-auth-form
                        data-auth-mode="login"
                        action="<?= htmlspecialchars(kb_app_url('/api/auth.php?action=login'), ENT_QUOTES, 'UTF-8'); ?>"
                        method="post"
                        novalidate
                    >
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(kb_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                        <label for="login-email">Email</label>
                        <input id="login-email" type="email" name="email" placeholder="username@gmail.com" required>

                        <label for="login-password">Password</label>
                        <div class="password-field">
                            <input id="login-password" type="password" name="password" placeholder="Password" required>
                            <button class="password-toggle" type="button" data-toggle-password="login-password" aria-label="Show password">&#9675;</button>
                        </div>

                        <a class="helper-link" href="register">Need an account first?</a>

                        <button class="primary-action" type="submit" data-auth-submit>Sign in</button>
                    </form>

                    <?php if ($googleAuthEnabled): ?>
                        <p class="auth-divider">or continue with</p>
                        <div class="social-row"><a href="<?= htmlspecialchars($googleAuthUrl, ENT_QUOTES, 'UTF-8'); ?>" class="social-btn google" aria-label="Continue with Google">G</a></div>
                    <?php endif; ?>

                    <p class="auth-footer">Don't have an account yet? <a href="register">Register for free</a></p>
                    <details class="auth-footer"><summary>Need another verification email?</summary><form id="resend-verification-form" class="auth-form" action="<?= htmlspecialchars(kb_app_url('/api/auth.php?action=resend-verification'), ENT_QUOTES, 'UTF-8'); ?>" method="post"><input type="hidden" name="_csrf" value="<?= htmlspecialchars(kb_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"><label for="resend-email">Email address</label><input id="resend-email" type="email" name="email" required><button class="primary-action" type="submit">Resend verification</button><p class="auth-message" id="resend-message" role="status" hidden></p></form></details>
                </article>
            </section>
        </div>
    </div>

    <script src="/assets/js/navigation.js" defer></script>
    <script src="/assets/js/auth.js" defer></script>
    <script>
    document.getElementById('resend-verification-form')?.addEventListener('submit', async event => { event.preventDefault(); const form=event.currentTarget, box=document.getElementById('resend-message'), button=form.querySelector('button'); button.disabled=true; try { const response=await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'}}); const result=await response.json(); box.hidden=false; box.className='auth-message '+(result.success?'auth-message-success':'auth-message-error'); box.textContent=result.message||'Unable to send the message.'; } catch { box.hidden=false; box.className='auth-message auth-message-error'; box.textContent='Unable to reach the server. Please try again.'; } finally { button.disabled=false; } });
    </script>
</body>
</html>
