# Hostinger: kanbritech.com

The academy will replace the current website on the company root domain. The
Hostinger document root is:

```text
/home/u815134936/domains/kanbritech.com/public_html
```

## Before replacing the company website

Back up the current website files, its `.htaccess`, and its database. Store the
backup outside `public_html` and verify it can be restored. The academy release
replaces the existing root site's entry point and routing files. Do not reuse the
company application's database for the Academy.

## Upload layout

Upload the latest release ZIP into `public_html` and extract its contents
directly there, not into an extra folder. Ensure hidden files are visible in File
Manager. The extracted root `.htaccess` routes public requests into `public/` and
blocks private application directories. Keep the root and `public/.htaccess`
files together. Remove the uploaded ZIP after extraction.

The resulting layout must include:

```text
/home/u815134936/domains/kanbritech.com/public_html/
    .htaccess
    .env.example
    .env                 (create privately on the server)
    DEPLOYMENT.md
    composer.json
    composer.lock
    vendor/              (PHPWord document-export dependency; keep private)
    public/
        .htaccess
        .user.ini
        index.php
        assets/
        admin/
        api/
    content/
    storage/
    deployment/
```

Do not move `public/` contents out of that folder: the runtime expects this
layout. The Academy URL is `https://kanbritech.com/` with no `/academy` suffix.

## Git redeploys and admin-authored files

This application stores admin-authored lessons, exam papers, syllabus structure,
and footer links in tracked files under `content/`. A Git redeploy can replace
server edits with the branch version. Download an admin backup before every
redeploy and merge any server-authored changes back into GitHub before pushing.
Keep automatic deployment paused until this content-sync workflow is followed.
Uploaded documents, library files and database data are kept under `storage/`
and are not included in Git; preserve them during deployment. Do not configure
deployment to clean or delete untracked files from `public_html`.

## Environment and database

Create a dedicated MySQL database and user for the Academy in hPanel. Copy
`.env.example` to `.env` in `public_html` and enter the exact `DB_HOST`,
`DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASS` provided by Hostinger. Set:

```dotenv
APP_NAME="Kanbritech Academy"
APP_ENV=production
APP_URL=https://kanbritech.com
TRUST_PROXY=false
```

Use the exact database hostname shown in hPanel; do not assume it is
`127.0.0.1`. Remove trailing spaces from every `.env` value. Use unique,
newly generated database and administrator passwords, and never reuse one
password for both accounts. Keep all secrets only in the server `.env`.

Import the Academy's local database backup into this dedicated database before
running setup if you need to preserve its Academy accounts and learning records.
Do not import the old company application's database. Preserve user IDs and
password hashes in the Academy backup. Never upload a SQL dump into a public
folder; use phpMyAdmin's import facility and retain an encrypted off-server copy.

Set a real bootstrap admin email and random password of at least 16 characters.
After setup, remove `ADMIN_PASSWORD` from `.env`. Environment variables override
`.env`. Avoid newlines and surrounding quotes in passwords because the app uses
a simple line-based environment parser.

## PHP, storage and setup

Select PHP 8.2+ for the Academy. Enable `pdo_mysql`, `mbstring`, `session`,
`json`, `openssl`, `dom`, `curl`, `fileinfo` and `zip`. PHP needs write access to
`storage/` and its subfolders, `content/courses/`, and `public/assets/images/`
for uploaded lesson and exam diagrams. Do not use permissions `777`.

If SSH is available, run from the domain document root:

```sh
cd /home/u815134936/domains/kanbritech.com/public_html
php deployment/setup.php
php deployment/check.php
```

Verify the CLI PHP version matches the website's PHP handler. If your plan lacks
SSH, ask Hostinger to run these commands or use a one-time private cron job and
remove it immediately. Never expose an installation page publicly. Setup creates
missing tables and a bootstrap admin but does not reset existing accounts or
overwrite authored course lessons.

## HTTPS and canonical domain

Issue or retain a valid SSL certificate for `kanbritech.com`; include
`www.kanbritech.com` if it is enabled. The app redirects `www` to the canonical
root domain. Confirm HTTPS works before inviting learners. The app's production
URLs, canonical metadata, sitemap and OAuth callback target `https://kanbritech.com`.

Update the Google OAuth client's authorized redirect URI to:

```text
https://kanbritech.com/auth/google/callback/
```

In the Google Auth Platform, set the app name to Kanbritech Academy, add
`https://kanbritech.com` as the authorized domain and homepage, and set the
privacy-policy link to `https://kanbritech.com/privacy`. Use the existing Web
application OAuth client or create one. Its JavaScript origin is
`https://kanbritech.com`; its authorized redirect URI is the exact callback
above. The app requests only `openid`, `email` and `profile` scopes.

Store the client secret only in the private server `.env`, then set:

```dotenv
SOCIAL_AUTH_ENABLED=true
GOOGLE_CLIENT_ID=the-web-client-id
GOOGLE_CLIENT_SECRET=the-web-client-secret
GOOGLE_REDIRECT_URI=https://kanbritech.com/auth/google/callback/
```

If a client secret has been shared outside the private hosting configuration,
reset it in Google Cloud and put the newly issued secret in the server `.env`.

The Google sign-in button stays hidden until the feature flag, client ID,
client secret and exact callback are all configured. The production preflight
checks the credentials and callback if sign-in is enabled. Configure a support
email and developer contact you monitor. If the consent screen is in Testing,
add the intended testers; publish the app when it is ready for public sign-in.
Google may require brand verification before displaying the app name/logo or
approving broader use. See Google's [OAuth web-server guide](https://developers.google.com/identity/protocols/oauth2/web-server)
and [branding instructions](https://support.google.com/cloud/answer/15549049).

In Google Analytics, update the web stream URL to `https://kanbritech.com`; the
existing measurement ID may remain. In Search Console, inspect the root property
and submit `https://kanbritech.com/sitemap.xml`.

## Mandatory live checks

Confirm `/`, `/login`, `/register`, `/admin/`, `/course?course=html&topic=introduction`,
`/site-map`, `/sitemap.xml` and `/robots.txt` work. Confirm the sitemap uses
`https://kanbritech.com/` URLs and public lessons are indexable.

Each path below must return 403 or 404 without exposing file contents:

```text
https://kanbritech.com/.env
https://kanbritech.com/.env.example
https://kanbritech.com/storage/
https://kanbritech.com/content/courses/html/course.json
https://kanbritech.com/content/courses/html/introduction/lesson.php
https://kanbritech.com/deployment/setup.php
https://kanbritech.com/public/includes/app.php
https://kanbritech.com/public/Views/admin-workspace.php
```

If any private path can be read, stop and ask Hostinger to correct the rewrite or
access rules before using the site. This fixed-root layout depends on working
Apache overrides. Do not leave the previous company site's files or database
publicly accessible after the replacement.

Test registration/login, admin authorization, paid lesson/API restrictions,
manual enrollment, progress/resume, revocation and Try Coding. Create a backup
in Admin > Backups, download it securely off-server and test a restore. Schedule
regular off-server backups and rotate PHP/server logs.

Google Search Console indexing, rankings and traffic are not guaranteed. Review
content licensing and the privacy notice for the live analytics and consent
configuration before enabling ads.
