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
    header('Location: ' . kb_app_url('/'));
    exit;
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>try{if(localStorage.getItem('kb-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script>
    <title>Kanbritech Learn | Register</title>
    <?php require __DIR__ . '/Views/components/analytics.php'; ?>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(kb_brand_icon_url(), ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/auth.css?v=google-button-20261207">
</head>
<body class="auth-page">
    <div class="auth-scene auth-scene-register">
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
                    <h1>Register</h1>

                    <div class="auth-message" data-auth-message hidden></div>

                    <form
                        class="auth-form"
                        data-auth-form
                        data-auth-mode="register"
                        action="<?= htmlspecialchars(kb_app_url('/api/auth.php?action=register'), ENT_QUOTES, 'UTF-8'); ?>"
                        method="post"
                        novalidate
                    >
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(kb_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                        <label for="register-name">Full Name</label>
                        <input id="register-name" type="text" name="name" placeholder="Enter your full name" required>

                        <label for="register-email">Email</label>
                        <input id="register-email" type="email" name="email" placeholder="username@gmail.com" required>

                        <label for="register-password">Password</label>
                        <div class="password-field">
                            <input id="register-password" type="password" name="password" placeholder="Create password" required>
                            <button class="password-toggle" type="button" data-toggle-password="register-password" aria-label="Show password">&#9675;</button>
                        </div>

                        <label for="register-confirm">Confirm Password</label>
                        <div class="password-field">
                            <input id="register-confirm" type="password" name="confirm_password" placeholder="Confirm password" required>
                            <button class="password-toggle" type="button" data-toggle-password="register-confirm" aria-label="Show password">&#9675;</button>
                        </div>

                        <button class="primary-action" type="submit" data-auth-submit>Create account</button>
                    </form>

                    <?php if ($googleAuthEnabled): ?>
                        <p class="auth-divider">or sign up with</p>
                        <div class="social-row"><a href="<?= htmlspecialchars($googleAuthUrl, ENT_QUOTES, 'UTF-8'); ?>" class="social-btn google"><svg class="google-mark" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.99.66-2.25 1.06-3.71 1.06-2.85 0-5.26-1.92-6.12-4.5H2.19v2.84C4.01 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.88 13.07a6.96 6.96 0 0 1 0-4.14V6.09H2.19a11 11 0 0 0 0 9.82l3.69-2.84z"/><path fill="#EA4335" d="M12 4.36c1.62 0 3.08.56 4.23 1.67l3.17-3.17C17.45 1.09 14.97 0 12 0 7.7 0 4.01 2.47 2.19 6.09l3.69 2.84c.86-2.58 3.27-4.57 6.12-4.57z"/></svg><span>Sign up with Google</span></a></div>
                    <?php endif; ?>

                    <p class="auth-footer">Already have an account? <a href="login">Sign in here</a></p>
                </article>
            </section>
        </div>
    </div>

    <script src="/assets/js/navigation.js" defer></script>
    <script src="/assets/js/auth.js" defer></script>
</body>
</html>
