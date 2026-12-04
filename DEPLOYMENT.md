# Hosting Kanbritech Academy

Start with deployment/ACADEMY-LAUNCH.md for this domain's launch checklist.
For your Hostinger fixed document root, follow deployment/HOSTINGER.md instead
for upload layout and protected-root rules; keep the requirements/checks here.

## Supported target

Use PHP 8.2+ with MySQL/MariaDB, Apache 2.4 with mod_rewrite, HTTPS, and a domain
or domain at the site root. This deployment targets https://kanbritech.com.
Subdirectory URLs such as /academy are not supported by the current frontend.
Enable pdo_mysql, mbstring, session, json, openssl, dom, curl, fileinfo, and zip.
The runtime zip extension powers admin backup and restore. Composer is needed
when preparing a release; the release ZIP includes the locked PHPWord runtime
dependency for lesson Word exports. Node.js is not needed at runtime.
Google Fonts are optional external resources; critical CSS is bundled locally.

## Deployment steps

1. Take an off-server backup of the current database and content/courses first.
2. Extract the release into a private application directory. Point your domain's
   document root to its public/ directory, NOT to the application directory.
   In cPanel, use the domain's document-root setting; ask the host to configure
   this if it is unavailable. Do not move public/ away from its sibling folders.
   Before building the release ZIP, run `composer install --no-dev --prefer-dist --optimize-autoloader`
   from the application root so the package includes PHPWord and its dependencies.
3. Create a dedicated MySQL database (utf8mb4 charset) and database user. Copy .env.example to .env
   in the private application root. Set APP_ENV=production,
   APP_URL=https://kanbritech.com, DB_HOST/DB_PORT/DB_NAME/DB_USER/DB_PASS, and initial admin name,
   email and a unique random password of at least 16 characters. The included
   placeholders are NOT usable production values. Environment variables override
   .env. Values containing # are supported; avoid newlines and surrounding quotes
   inside passwords because this app uses a simple line-based environment parser.
4. Enable a valid TLS certificate and HTTP-to-HTTPS redirection using the host's
   SSL tools. Enable Apache overrides so public/.htaccess is honored. A virtual
   host template is included in deployment/apache-vhost.conf for VPS hosting.
   Behind a trusted TLS-terminating proxy, set TRUST_PROXY=true only when direct
   access to the origin is blocked and the proxy replaces X-Forwarded-Proto.
   Configure the server's trusted real-IP handling for rate limits; the app does
   not trust X-Forwarded-For from arbitrary clients.
5. Let the PHP worker write storage/ and all its subdirectories (including
   storage/library/ for uploaded documents, ebooks, slides and audio),
   content/courses/ (including lesson files and manifests), and
   public/assets/images/ for school and exam question diagrams. Typical permissions:
   private files 640, private directories 750 with correct owner/group. Public
   assets may need 644/755 for the web server. Resource uploads are capped at
   32 MB; public/.user.ini sets upload_max_filesize=32M and post_max_size=36M.
   Never use world-writable 777.
6. For an existing installation, import a consistent MySQL backup before setup.
   Then run from the application root using the host's PHP CLI:

   ```sh
   php deployment/setup.php
   php deployment/check.php
   ```

   Setup creates missing tables and a missing bootstrap admin; it does not reset
   an existing account or overwrite file lessons. Production web requests never
   install schemas or silently create a fallback SQLite database. After initial
   setup, remove ADMIN_PASSWORD from .env/environment. Existing administrators
   can change credentials through Studio > Account. Future setup runs accept an
   empty ADMIN_PASSWORD when an administrator already exists.
7. Run the browser checks below before opening the site to students.

If your host has no CLI, ask it to run setup/check or use its scheduled-job
facility once and remove that job immediately. Do NOT upload a public browser
installer. Database credentials initially need CREATE/ALTER for setup. Runtime
needs SELECT/INSERT/UPDATE/DELETE; revoke schema privileges after setup if the
host supports a separate migration account. Admin content editing still needs
filesystem write permission.

## Important database migration warning

Local development can fall back to storage/kanbritech.sqlite when MySQL is
unavailable. Check the ACTUAL active database before exporting. A MySQL dump
does not include records living in SQLite. Do not upload a SQLite file or import
a raw SQLite SQL dump into MySQL. If local data is in SQLite, perform and verify
a separate data migration before launch. The release ZIP deliberately contains
NO database or user accounts. A fresh setup creates a new initial admin only.
To retain accounts/enrollments/progress, migrate users (including password hashes
and IDs), course_enrollments, lesson_progress, course_resume, and any DB-based
course/category/section/topic records together. Never renumber user IDs.

## Before launch

- Confirm deployment/check.php passes WITHOUT --local on the actual host.
- Check /, /login, /register, /course?course=html&topic=introduction and /admin/.
- Old /index.php and page .php URLs should redirect to clean URLs.
- Check /content/courses/html/course.json, /.env, /storage/, /deployment/setup.php,
  /includes/app.php, /Views/admin-workspace.php, and /.user.ini return 403/404.
  Never continue if any private content can be downloaded.
- Register a disposable student; confirm login/logout and admin role restrictions.
- Use a disposable paid course to verify guest/API locking, manual enrollment,
  completion, resume, revocation and restored progress. Remove the test account
  and course afterwards. Free courses must remain untracked and public.
- Verify Try Coding edits stay temporary and do not change lesson files.
- Test HTTPS secure/HttpOnly session cookies, responsive layouts and error logs.
- Configure Google OAuth only if needed: use the exact HTTPS callback shown in
  .env.example. Leave SOCIAL_AUTH_ENABLED=false otherwise. Ads and API keys are
  optional and must be configured separately. Online payment processing is NOT
  implemented; payment confirmation and enrollment are manual.

## AdSense readiness

The public About, Contact and Privacy pages are available at /about, /contact
and /privacy and are included in the sitemap. Review the privacy text against
the live hosting, account, retention and consent practices before launch. Set
CONTACT_EMAIL to an inbox that is actively monitored, or keep the company
website contact link current.

GA4 tracking is controlled by GA_MEASUREMENT_ID. The deployment template includes
the Kanbritech Academy web stream ID; set the same value in the private production
.env to enable tracking. Leave it empty to disable tracking. Do not use the Google
OAuth client ID. Review the privacy notice and configure any consent controls
required for your visitors and jurisdictions before collecting data.

ADS_ENABLED is false by default. Do not enable it until Google approves the
site and you have entered the exact AdSense publisher client ID and ad slot IDs
in the private production .env. Publish ads.txt only with the exact record
provided in the AdSense account; never guess a publisher ID. Do not request or
reward ad clicks, place ads where they can be mistaken for navigation, or test
by clicking your own live ads. For personalized ads in the EEA, UK or
Switzerland, configure a Google-certified IAB TCF CMP as currently required by
Google. Review content ownership and licensing for every course, image and
past-question paper before monetization; a topic outline or attribution alone
does not establish permission to republish protected material.

## Backups and updates

Create an archive from Admin > Backups, download it to a private off-server
destination daily and before each update, and test a restore. App archives include
the configured database, content, school and exam diagram images, and content revision copies; they
exclude app code, .env, sessions and logs. Local content backups under
storage/backups are convenient history, not disaster recovery. Keep .env separately encrypted.
Do not back up live sessions for deployment. Retain and rotate PHP/server logs.
Set display_errors=Off, log_errors=On and expose_php=Off in the host's PHP settings;
public/.user.ini applies supported per-directory settings on PHP-FPM/CGI.

Never extract a later release over authored content/courses, .env, or storage
without comparing and backing them up. The ZIP includes THIS checkout's lessons
for first installation; on upgrades deploy changed code/assets selectively and
keep server-authored content. Restore code AND a matching database backup if a
schema migration must be rolled back. On multiple web servers, sessions, rate
limits, writable content and edit locks require shared storage or a redesign;
this release targets one application server.

## Building a release locally

Compiled CSS is included. If PHP templates, frontend JS, or course classes change,
rebuild it from the application root:

```sh
npm install --prefix deployment --ignore-scripts
node deployment/node_modules/tailwindcss/lib/cli.js -c deployment/tailwind.config.cjs -i deployment/tailwind.css -o public/assets/css/tailwind.css --minify
php deployment/check.php --local
php deployment/build-release.php
```

The generated ZIP is in storage/releases/. It excludes .env, all live storage,
databases, backups, test tools, node_modules, and unused architecture scaffolding.
Do not upload the whole development checkout. Final domain, host PHP configuration,
SSL, database import, backup scheduling and DNS still require host-specific setup.
