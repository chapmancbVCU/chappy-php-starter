---
layout: post
title:  "Version 4.7.0 Security Release Notes!"
date:   2026-12-28 15:00:00 -0500
categories: release
---
---

🎉 **Version 4.7.0 of the Chappy PHP Framework is here!**

This release fixes a security issue with profile descriptions, and adds a way to get text from forms without encoding it.

> ⚠️ **Update as soon as possible if people can register on your site.**

---

## 🔒 Security

### Who is affected
Projects that use framework version 4.6.0 or earlier with the PHP views for the admin dashboard or profiles.  Projects that use the React views for these pages are not affected.

Someone could register with a script in their description.  It ran when an administrator opened the details page for that user.

### What to do
**1. Update the framework.**  This also installs `symfony/html-sanitizer`.
```bash
composer update chappy-php/chappy-php-framework -W
```

**2. Check your own copies of the views.**  Composer does not update files in your project:
```bash
grep -rn "htmlspecialchars_decode" app resources
```
Replace `htmlspecialchars_decode(stripslashes(...))` with `safeHtml(...)`.

---

## ✨ New Features

### Added
- `$this->request->raw()` returns text as it was typed.  Use it with React views so that `O'Brien` is no longer displayed as `O&#039;Brien`.
- `raw()` in the `JsonResponse` trait does the same for JSON requests, and keeps numbers, booleans, and null.
- `safeHtml()` displays text from TinyMCE and removes anything that could run code.
- `e()` has a second parameter that prevents text from being encoded twice.

### Changed
- `FormHelper` functions escape the values and attributes they display.  Text that is already encoded is not encoded a second time.
- React controllers that are generated for registration, profiles, and editing users save text as it was typed.  Controllers in existing projects are not changed.
- Colors and alignment from TinyMCE are no longer displayed in the PHP views for descriptions, since styles are removed.

### Fixed
- Page titles no longer display codes for characters such as apostrophes.
- The `SafeHtml` React component no longer removes formatting from HTML that contains `&amp;`.

### Good to Know
- `get()` works the same as before, so nothing changes until you use `raw()`.
- Read [Getting Text as It Was Typed](https://chapmancbvcu.github.io/chappy-php-starter/input_and_request_handling#raw) before you switch.  PHP views must use `e()`, and text that is already saved must be decoded one time.
- Do not use `raw()` for usernames or passwords.

---

<br>

## 📘 Documentation

Everything is documented in the user guide:  
👉 [https://chapmancbvcu.github.io/chappy-php-starter/](https://chapmancbvcu.github.io/chappy-php-starter/)

<br>

---

Thank you to everyone testing, building, and exploring Chappy v4!
