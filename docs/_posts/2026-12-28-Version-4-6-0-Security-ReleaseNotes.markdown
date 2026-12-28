---
layout: post
title:  "Version 4.6.0 Security Release Notes!"
date:   2026-12-28 13:00:00 -0500
categories: release
---
---

🎉 **Version 4.6.0 of the Chappy PHP Framework is here!**

This release fixes a critical security issue with file uploads, and adds a command for viewing logs.

> ⚠️ **Update as soon as possible, especially if people can register on your site.**

---

## 🔒 Security

### Who is affected
Every project that uses framework version 4.5.0 or earlier.

Files that failed validation were stored anyway. The registration form accepts a profile image, so someone without an account could store a PHP file. If your web server files are from version 4.4.0 or earlier, they could also run it.

### What to do
**1. Update the framework.**
```bash
composer update chappy-php/chappy-php-framework
```

**2. Complete the steps from the 4.5.0 release if you haven't yet.**  Composer does not update `.htaccess`, `server.php`, or your Nginx rules.  See the [4.5.0 release notes](https://github.com/chapmancbVCU/chappy-php-starter/releases/tag/v4.5.0).

**3. Check for files that should not be there.**  This should not list anything:
```bash
find storage -type f -iname '*.ph*'
```
If you find a file that you did not add, treat the server as compromised and change every password and key in `.env`.

### Check your own uploads
- `Uploads::handleUpload()` now returns null when a file is not allowed.  Previously, it only returned null when no file was sent.  If your controller shows a message such as "You must choose a file" for null, check for existing errors first.
- Extensions that a server or browser could run, such as `php`, `html`, and `js`, are always rejected, even if the type is in `$allowedFileTypes`.
- The extension for common image types must match the contents of the file.

---

## ✨ New Features

### Added
- `log:show` command displays new log entries as they are added.

### Fixed
- An empty slot in a form with multiple files no longer causes validation to be skipped for the others.

---

<br>

## 📘 Documentation

Everything is documented in the user guide:  
👉 [https://chapmancbvcu.github.io/chappy-php-starter/](https://chapmancbvcu.github.io/chappy-php-starter/)

<br>

---

Thank you to everyone testing, building, and exploring Chappy v4!
