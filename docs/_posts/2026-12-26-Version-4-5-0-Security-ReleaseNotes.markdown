---
layout: post
title:  "Version 4.5.0 Security Release Notes!"
date:   2026-12-26 16:45:00 -0500
categories: release
---
---

🎉 **Version 4.5.0 of the Chappy PHP Framework is here!**

This release fixes a security issue that affects existing projects, and adds a command for backing up your database.

> ⚠️ **Running `composer update` does not fix the security issue.  You must update files in your project.  See the steps below.**

---

## 🔒 Security

### Who is affected
Every project created with version 4.4.0 or earlier.

The project directory is the root of your web site, and web servers were allowed to send most of the files in it to anyone who asked.

| File | Apache | Nginx (from our guide) | `php console serve` |
|------|--------|-------|---------------------|
| `.env` | Exposed | Blocked | Exposed |
| Files in `storage`, such as logs | Exposed | Exposed | Exposed |
| `database/database.sqlite` | Exposed | Exposed | Exposed |

The `.env` file contains your `APP_KEY` along with database and mail passwords.

### What to do
**1. Update the files in your project.**  This replaces `.htaccess` and `server.php`, so save any changes you made to them first:
```bash
cp .htaccess .htaccess.old
cp server.php server.php.old
curl -fo .htaccess https://raw.githubusercontent.com/chapmancbVCU/chappy-php-starter/v4.5.0/.htaccess
curl -fo server.php https://raw.githubusercontent.com/chapmancbVCU/chappy-php-starter/v4.5.0/server.php
```

**2. If you use Nginx, update your server configuration.**  Nginx does not use `.htaccess`.  Copy the new `location` rules from the [LEMP guide](https://chapmancbvcu.github.io/chappy-php-starter/lemp), and then reload Nginx.

**3. Check that private files are blocked.**  You should not see your settings, a log, or JSON:
```bash
curl -L https://your-site/.env
curl -L https://your-site/storage/logs/app.log
curl -L https://your-site/composer.json
```

**4. If your site was reachable by others, change your passwords.**  This includes `APP_KEY` and every password and token in your `.env` file.

### Check before you update these files
- Only certain files can be downloaded now.  If your application displays uploads from another directory, such as `uploads/`, move them to `storage/app/public/` or add a rule for that directory.  See [Files Browsers Can Download](https://chapmancbvcu.github.io/chappy-php-starter/directory_structure#browser-files).
- `index.php` is the only PHP file that can be run from a browser.
- The `/docs` and `/api-docs` rules were removed from `.htaccess` since those directories are no longer part of the project.

---

## ✨ New Features

### Added
- `db:backup` command creates a compressed backup of a MySQL, MariaDB, or SQLite database.
  - `--keep` deletes older backups.
  - `--path` sets the directory for the backup.
- `Shell::pipe()` sends the output of each command to the next one.  It fails if any of the commands fail, and tells you which ones.
- `Shell::saveTo()` saves output directly to a file.  An existing file is only replaced if the command is successful.
- `Shell::fake()` supports both functions.

### Fixed
- `make:controller` asks for the name of the layout.  Previously, it asked for the name of the controller a second time.

### Good to Know
- `db:backup`, `pipe()`, and `saveTo()` require `bash`.
- A backup contains all of your data.  When you use Nginx, complete the security steps above or use `--path` to save backups outside of your project.

### Documentation
- Added sections about database backups, connecting commands, and saving output.
- Added a list of files that browsers can download.
- Updated the LAMP and LEMP guides with safer settings and steps to check your site.

---

<br>

## 📘 Documentation

Everything is documented in the user guide:  
👉 [https://chapmancbvcu.github.io/chappy-php-starter/](https://chapmancbvcu.github.io/chappy-php-starter/)

<br>

---

Thank you to everyone testing, building, and exploring Chappy v4!
