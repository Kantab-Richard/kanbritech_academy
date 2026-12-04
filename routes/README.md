# Clean URLs

Start the local server from the project root using the command in RUN.ME:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8002 -t public public/router.php
```

Use `/`, `/login`, `/register`, `/course?course=html&topic=hex`,
`/user_dashboard`, `/admin/`, and `/admin/file-lessons`.
PHP filenames remain internal. Existing `.php` page links redirect permanently
with their query parameters intact. Old POST requests and existing `/api/*.php`
endpoints remain compatible and do not redirect.

The local router only exposes page routes, API handlers, and public assets.
Apache deployments use `public/.htaccess` and require mod_rewrite with overrides
enabled. Prefer setting the document root to `public`. The project root
`.htaccess` forwards requests into `public` when using the project directory.

Public URLs without extensions are a presentation choice, not a way to guarantee
that the server technology cannot be identified. Application responses also
omit the optional X-Powered-By header.

Apache rewrite reference: https://httpd.apache.org/docs/2.4/mod/mod_rewrite.html
