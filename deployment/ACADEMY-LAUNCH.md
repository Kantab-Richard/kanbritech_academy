# Launch kanbritech.com

Hostinger root-domain document root:
/home/u815134936/domains/kanbritech.com/public_html.
Follow HOSTINGER.md for its protected-root layout instead of changing the root.

## Prepared configuration

The production template, installer guard, preflight checker and Apache virtual
host target https://kanbritech.com. Canonical URLs, sitemap URLs, social
metadata, redirects and authentication links use APP_URL automatically. The
optional Google OAuth callback is:

```text
https://kanbritech.com/auth/google/callback/
```

Local development stays at http://127.0.0.1:8002 with indexing disabled. This
package has NOT changed DNS, uploaded files, issued SSL, migrated a database,
or submitted anything to Google. Those steps require hosting/account details.

## 1. Back up the current company website

The user chose to replace the current kanbritech.com website with the Academy.
Back up the existing files, routing configuration and database off-server before
deployment. The Academy uses its own database. Do not import the company
application's database or change DNS, mail or nameservers for this file replacement.

## 2. Use the root-domain document root

Do not create a subdomain for this setup. Hostinger's root-domain document root
is `/home/u815134936/domains/kanbritech.com/public_html`; upload the release
contents directly into that directory and follow HOSTINGER.md. This replaces the
current company site. The root `.htaccess` forwards requests into `public/` while
blocking private application folders. Verify every private-file blocking check
before launch.

If a different host lets you set the document root, use the private application
directory's `public/` subdirectory and keep `content/`, `storage/`, `deployment/`
and `.env` beside it. On a VPS, adapt apache-vhost.conf filesystem and certificate
paths and enable the host's PHP 8.2+ handler. The PHP development server is not
production hosting. This package targets Apache; Nginx needs equivalent routing
and private-file restrictions before launch.

## 3. Confirm root-domain DNS

At the DNS provider authoritative for kanbritech.com, check the existing root
record first. Keep it pointed at Hostinger; only use the address the provider
gives you if the root record must be corrected:

| Type | Name | Value |
| --- | --- | --- |
| A | @ | YOUR_HOSTING_IPV4_ADDRESS |

The company root currently serves the existing site, so confirm its existing DNS
already points to this Hostinger account before changing anything. Do not guess
an IP or CNAME target and do not change MX, TXT/SPF, DKIM or nameservers. Add or
change `www` only if you intend it to resolve to the same Hostinger site.

## 4. Enable HTTPS and set the environment

Issue or retain a valid certificate for kanbritech.com through the hosting SSL
facility and enable HTTP-to-HTTPS redirection. Copy .env.example to a private
.env on the HOST. Fill in actual database credentials and a real bootstrap admin
email/password. Keep these preset values:

```dotenv
APP_NAME="Kanbritech Academy"
APP_ENV=production
APP_URL=https://kanbritech.com
TRUST_PROXY=false
```

Leave TRUST_PROXY=false for direct HTTPS hosting. Set true only behind a trusted
TLS-terminating proxy that replaces forwarded headers, with origin access
restricted appropriately. Configure trusted real-IP handling on the web server
for per-IP rate limits. Enable the PHP extensions and write permissions listed
in DEPLOYMENT.md. Do not upload the development .env as production configuration.

## 5. Migrate existing data and install

The local app was verified to use MySQL during preparation. Take a fresh,
consistent export with phpMyAdmin or database backup tools. Import it into the
academy's OWN hosting database BEFORE setup to retain accounts and learning data.
Include users, course_enrollments, lesson_progress, course_resume and the course/
category/section/topic tables together. Preserve user IDs and password hashes.
Transfer dumps privately; they are deliberately excluded from the release ZIP.
Never put a dump under public/. Remove temporary transfer copies after verifying
the import. Keep an encrypted off-server backup.

Run from the deployed application root with the host's PHP CLI:

```sh
php deployment/setup.php
php deployment/check.php
```

Setup preserves existing accounts and lessons. For a new bootstrap account,
choose a random password of at least 16 characters. Remove ADMIN_PASSWORD from
the host environment/.env after initial setup. If no CLI is available, ask the
host to run the commands; never expose a browser installer.

## 6. Verify before inviting students

- Test https://kanbritech.com/, login, registration and admin access.
- Check a lesson and Try Coding on desktop and mobile.
- Verify paid lesson/API restrictions, manual enrollment, completion, resume,
  revocation and retained progress after re-enrollment.
- Verify /.env, /.user.ini, /content/courses/html/course.json, /storage/,
  /deployment/setup.php, /includes/app.php and /Views/admin-workspace.php are 403/404.
- Confirm production robots.txt does NOT say Disallow: / and public lessons do
  NOT have staging noindex tags. Account/private pages must remain noindex.
- Open /sitemap.xml and confirm URLs use https://kanbritech.com/ rather
  than localhost or a staging host.
- Confirm certificates, secure session cookies, clean URLs and redirects work.
- Schedule daily private off-server backups of MySQL and content/courses, and
  test a restore. Local content-edit backups are not sufficient disaster recovery.

The Google OAuth client ID and exact callback are included in `.env.example`.
In the Google Auth Platform, configure the Web application client with origin
`https://kanbritech.com` and callback
`https://kanbritech.com/auth/google/callback/`. Store the client secret only in
the private production `.env`; set `SOCIAL_AUTH_ENABLED=true` only after the
secret and exact callback are configured. The app hides Google sign-in until all
required settings match. Never publish the client secret. Online
checkout/payment verification is NOT implemented; paid enrollment remains manual.

## 7. Search launch

Verify the live property in Google Search Console, then submit:

```text
https://kanbritech.com/sitemap.xml
```

Inspect representative lesson URLs. Indexing, rankings and traffic are not guaranteed. See
content/SEO.md for the discovery setup and ongoing content work.

On upgrades, preserve LIVE .env, storage/ and authored course files. Do not
blindly overwrite server-edited content with a development ZIP.
