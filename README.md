# Kanbritech Academy

Kanbritech Academy is a PHP learning platform with coding courses, school syllabuses, BECE/WAEC past questions, and a document library.

## Hostinger Git deployment

The app expects this repository's root in Hostinger's `public_html` directory. Keep both the root `.htaccess` and `public/.htaccess`; the root rules route requests into `public/`. Do not deploy only the contents of `public/`.

1. Back up the existing site and database outside `public_html` before the first deployment.
2. Connect the GitHub repository from Hostinger's **Advanced → Git** page, select the `main` branch, and use `public_html` as the deployment directory.
3. Create a private `.env` on the server from `.env.example`, then set the production URL and Hostinger database details. Never commit or upload a local `.env`.
4. Use PHP 8.2+ with the extensions listed in [DEPLOYMENT.md](DEPLOYMENT.md). Run `php deployment/setup.php`, then `php deployment/check.php` from the deployed repository root.
5. Verify HTTPS, clean URLs, private-file blocking, login, and backups before inviting learners.

See [deployment/HOSTINGER.md](deployment/HOSTINGER.md) for the full host-specific instructions.

## Important: authored content and automatic redeploys

The admin editors save lessons, exam papers, syllabus structure, and footer links into files under `content/`. Those files are tracked in Git. A Hostinger redeploy can replace server-edited files with the versions on the selected branch. Before every redeploy, export a backup and merge any server-authored content changes back into GitHub. Keep automatic deployment paused until this workflow is in place. Uploaded library files and databases live under `storage/`, which is excluded from Git and must be preserved separately on the server.

## Local development

Run the PHP development server from the repository root:

```powershell
php -S 127.0.0.1:8002 -t public public/router.php
```

Local configuration belongs in `.env`; it is ignored by Git. Production setup and release-building steps are in [DEPLOYMENT.md](DEPLOYMENT.md).
