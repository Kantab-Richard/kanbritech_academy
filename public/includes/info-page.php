<?php
declare(strict_types=1);
require_once __DIR__ . '/app.php';

$pages = [
    'about' => ['About Kanbritech Academy', 'Learn about Kanbritech Academy: coding courses, school syllabuses, exam practice and tuition.', 'About'],
    'contact' => ['Contact Kanbritech Academy', 'Contact the team behind Kanbritech Academy for help with learning content or your account.', 'Contact'],
    'privacy' => ['Privacy Policy', 'How Kanbritech Academy handles account, learning, technical and advertising-related information.', 'Privacy'],
];
if (!isset($pages[$infoPage ?? ''])) {
    http_response_code(404);
    $infoPage = 'about';
}
[$title, $description, $label] = $pages[$infoPage];
$seo = ['title' => $title . ' | Kanbritech Academy', 'description' => $description, 'canonical' => kb_app_url('/' . $infoPage)];
$contactEmail = trim((string) kb_app_env('CONTACT_EMAIL', ''));
$contactEmail = filter_var($contactEmail, FILTER_VALIDATE_EMAIL) ? $contactEmail : '';
$analyticsEnabled = preg_match('/^G-[A-Z0-9]+$/i', trim((string) kb_app_env('GA_MEASUREMENT_ID', ''))) === 1;
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script>try{if(localStorage.getItem('kb-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script>
<title><?= $escape($seo['title']); ?></title><?php kb_seo_head($seo); ?>
<?php require dirname(__DIR__) . '/Views/components/analytics.php'; ?>
<link rel="icon" href="<?= $escape(kb_brand_icon_url()); ?>"><link rel="stylesheet" href="/assets/css/tailwind.css"><link rel="stylesheet" href="/assets/css/info-pages.css">
</head><body class="info-content-body">
<?php require dirname(__DIR__) . '/Views/components/navbar.php'; ?>
<main class="info-page"><p class="info-eyebrow">KANBRITECH ACADEMY</p><h1><?= $escape($label); ?></h1>
<?php if ($infoPage === 'about'): ?>
    <p class="info-lead">Kanbritech Academy brings practical coding lessons, school syllabuses, exam practice and tuition together in one place.</p>
    <section><h2>What you can learn here</h2><p>Explore programming courses with topic-based explanations and editable examples, school subjects organized by class, and available BECE and WASSCE past-question practice. The academy also lists paid courses for learners seeking a more guided path.</p></section>
    <section><h2>How we approach learning</h2><p>Our aim is to make learning approachable and useful: explain concepts, give learners a chance to practise, and keep course material organized. Content and features may change as the academy develops.</p><p>Kanbritech Academy is an educational service from Kanbritech. Course completion on this site does not by itself represent an accredited qualification.</p></section>
<?php elseif ($infoPage === 'contact'): ?>
    <p class="info-lead">Need help with your account, a lesson, or a question on the site? Contact Kanbritech using one of these channels.</p>
    <section><h2>Get in touch</h2>
    <?php if ($contactEmail): ?><p>Email: <a href="mailto:<?= $escape($contactEmail); ?>"><?= $escape($contactEmail); ?></a></p><?php endif; ?>
    <p>Visit <a href="https://www.kanbritech.com/" target="_blank" rel="noopener noreferrer">the Kanbritech company website</a> to find the current contact options.</p>
    <p>When reporting a problem, include the page address and a short description. Do not send your password or payment-card details.</p></section>
<?php else: ?>
    <p class="info-meta">Last updated: November 5, 2026</p>
    <p class="info-lead">This policy describes the information Kanbritech Academy uses to operate the learning service. It should be reviewed and completed by the site operator before publication, especially for contact details and applicable legal requirements.</p>
    <section><h2>Information used</h2><p>When you create an account, the service processes information such as your name, email address and a protected password hash. It also processes course enrollments, lesson progress and resume information needed to provide account and learning features. The application may process session and security information to keep accounts working and help prevent abuse.</p><p>The document library counts views once per browser session per day and stores helpful/not-helpful feedback against a random browser-session token; it does not store an IP address for those metrics. Document reports contain the selected reason, optional details and submission time so administrators can review them. Do not include personal or sensitive information in report details.</p><p>Technical hosting providers may process request and error data while operating the service. Do not submit sensitive personal information in lesson editors or support requests.</p></section>
    <section><h2>Cookies and analytics</h2><p>The service uses browser storage such as session cookies for sign-in and essential site behavior. Optional Google sign-in is used only if enabled by the operator.
    <?php if ($analyticsEnabled): ?>This site uses Google Analytics 4 to measure visits, page views and general usage. Google may process online identifiers, device/browser details and usage data. See <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer">Google's Privacy Policy</a>.<?php else: ?>Google Analytics is not currently enabled on this site.<?php endif; ?></p></section>
    <section><h2>Advertising</h2><p>Advertising is disabled by default in the current application configuration. If the operator later enables Google AdSense, Google and its partners may use cookies or similar technologies and process device or usage information to serve, measure, and limit ads, subject to the controls and notices presented on the live site. See <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer">Google's Privacy Policy</a>.</p><p>Where required, the operator must provide an appropriate consent experience before serving personalized advertising. In particular, Google's current requirements call for a Google-certified consent management platform integrated with the IAB TCF when serving ads to users in the EEA, UK or Switzerland.</p></section>
    <section><h2>Use, retention and choices</h2><p>Information is used to provide accounts, learning access, course progress, security and support. The operator should retain it only as long as needed for those purposes or applicable obligations. You can request help with your account or personal information using the contact options on our <a href="/contact">Contact page</a>.</p><p>Do not use this service if you do not agree with this policy. The operator should update this page whenever actual data practices change.</p></section>
<?php endif; ?>
</main>
<footer class="info-footer"><a href="/">Kanbritech Academy</a><a href="/about">About</a><a href="/contact">Contact</a><a href="/privacy">Privacy</a><a href="/site-map">All learning</a></footer>
<script src="/assets/js/navigation.js"></script></body></html>
