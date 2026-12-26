# GitHub advisory for chappy-php-starter

Each heading below is a field on the form.

## Title
Private files in projects can be downloaded, including .env

## Ecosystem and versions
- Ecosystem: Composer
- Package name: chappy-php/chappy-php
- Affected versions: <= 4.4.0
- Patched versions: 4.5.0

## Severity
High, 7.5: CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N

## Weakness
CWE-552: Files or Directories Accessible to External Parties

## Summary
Projects created with Chappy.php use the project directory as the root of the web site. The `.htaccess` and `server.php` files included with a project, and the Nginx configuration in the user guide, allowed private files in that directory to be downloaded without logging in.

## Details
Requests were only sent to the application when the URL did not match a file that exists. When it did match, the web server sent the file.

- **Apache:** `.htaccess` skipped its routing rule for existing files, so `.env`, `storage/`, and `database/` were exposed.
- **`php console serve`:** `server.php` returned any file that exists, including `.env`.
- **Nginx:** The configuration in the user guide blocked hidden files such as `.env`, but not `storage/` or `database/`.

Version 4.5.0 only allows files that browsers need, such as those in `public/`, along with CSS, JavaScript, images, and fonts. All other requests are sent to the application. `index.php` is the only PHP file that can be run.

**Updating with Composer does not fix existing projects**, since these files belong to the project. To fix one:

1. Replace `.htaccess` and `server.php` with the versions from the v4.5.0 tag.
2. For Nginx, use the updated `location` rules from the LEMP guide.
3. If the site was reachable by others, change `APP_KEY` and every password and token in `.env`.

If you can't update right away on Apache, add this to the top of `.htaccess`, after `RewriteEngine On`:

```apache
RewriteRule (^|/)\.(?!well-known/) - [F]
RewriteRule ^(config|database|tests|app)(/|$) - [F]
RewriteRule ^storage/(?!app/public/|app/private/profile_images/) - [F]
```

## Proof of concept
On a project created with version 4.4.0 or earlier that is served by Apache:

```bash
curl http://example.test/.env
curl http://example.test/database/database.sqlite
```

The contents of each file are returned.

## Impact
Anyone who can reach the site can read database and mail passwords, the `APP_KEY`, logs, email attachments, and the entire database when SQLite is used. No account is required.
