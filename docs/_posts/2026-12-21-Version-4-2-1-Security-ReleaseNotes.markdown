---
layout: post
title:  "Version 4.2.1 Security Release Notes!"
date:   2026-12-21 21:00:00 -0500
categories: hotfix
---
---

**Security Release 4.2.1**

> ⚠️ **If your application is publicly reachable, upgrade as soon as possible.**

---

### Who is affected
All versions through 4.2.0.

When an error was not handled by your application, the detailed error page was displayed even when `DEBUG` was set to `false`.  This page includes source code and values from your `.env` file, such as database and mail passwords.

### What to do
1. Update the framework:
```bash
composer update chappy-php/chappy-php-framework
```
2. Confirm that `DEBUG=false` is set in the `.env` file on your server.
3. If your application was publicly reachable, change the passwords, keys, and tokens in your `.env` file.
4. Set `display_errors = Off` in the `php.ini` file on your server.

If you are unable to upgrade right away, comment out `$whoops->register();` in the framework's `src/core/ErrorHandler.php` file.  This change is lost the next time you run Composer, so upgrade when you can.

---

### Check before you upgrade
This release also contains changes that can affect existing applications:
- `php console test` and `php console react:test` return a failing exit code when any test fails.  Automated builds that were passing with failing tests will now fail.
- `Env::get()` returns `true` and `false` as booleans.  Update code that compares these values to the text `'true'` or `'false'`.
- Boolean text and `env()` values in config files are now converted.
- Numeric values from `.env` are always strings, including in tests.  Cast when you need a number: `(int)Env::get('MAX_USERS')`.
- Variables set by the system, such as those from Docker or CI, are now used and take priority over the `.env` file.
- `TestRunner::runTest()` returns `int`.  Custom test runners that override this function with a `void` return type must be updated.

---

### Security
- The detailed error page is only displayed when `DEBUG` is enabled.  Otherwise, errors are logged and users are presented with a generic page.
- `DEBUG` is treated as disabled when it is missing or has an unrecognized value.
- Values from `.env`, cookies, and fields with names such as `password` and `token` are masked on the detailed error page.

### Fixed
- Resolved issue where `DEBUG=false` was treated as enabled.
- Resolved issue where fatal errors and uncaught type errors were not written to the logs.
- Resolved issue where `DB_LOG_UNSAFE=false` was treated as enabled.
- Resolved crash when `LOGGING` is not set or has a value such as `true` or a number.
- Resolved issue where numbers in `.env.testing`, such as passwords with leading zeros, were changed.

### Changed
- Requests that accept `application/json` receive a JSON response when there is an unhandled error and `DEBUG` is disabled.
- `serve`, `serve:api`, and `serve:docs` commands return the exit code of the server.

### Under Development
- The `Console\Shell` classes are included in this release but are still under development.  Functions and behavior may change in a future release.

### Documentation
- Updated description of the `DEBUG` setting and the detailed error page.
- Corrected what happens when an action does not exist.

---

<br>

## 📘 Documentation

Everything is documented in the user guide:  
👉 [https://chapmancbvcu.github.io/chappy-php-starter/](https://chapmancbvcu.github.io/chappy-php-starter/)