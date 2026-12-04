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
    <link rel="stylesheet" href="/assets/css/auth.css">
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
                        <p class="auth-divider">or continue with</p>
                        <div class="social-row"><a href="<?= htmlspecialchars($googleAuthUrl, ENT_QUOTES, 'UTF-8'); ?>" class="social-btn google" aria-label="Continue with Google">G</a></div>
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
