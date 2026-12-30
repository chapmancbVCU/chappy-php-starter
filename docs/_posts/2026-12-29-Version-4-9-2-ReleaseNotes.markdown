---
layout: post
title:  "Version 4.9.2 Release Notes!"
date:   2026-12-29 20:45:00 -0500
categories: release
---
---

🎉 **Version 4.9.2 of the Chappy PHP Framework is here!**

This release fixes migrations for projects that use SQLite.

---

## 🐛 Fixed

### Migrations with SQLite
`migrate` ran every migration again each time, which added duplicate records to the `migrations` table.  Migrations that add a column failed the second time.

- Each migration now runs one time.
- Duplicate records are removed the next time you run `php console migrate`.
- `DB::count()`, `DB::tableExists()`, and `Model::count()` now return the correct result for SQLite.

If one of your own migrations inserts data, check that table for duplicates.  Only the `migrations` table is cleaned up for you.

### Keys in .env
`composer install` no longer replaces `APP_KEY` and the names of the session and cookie, which signed out every user.  They are only created when they are empty.

### Deleting ACLs
An ACL that is assigned to a user can no longer be deleted.

---

## ⬆️ Updating
```bash
composer update chappy-php/chappy-php-framework
php console migrate
```

MySQL and MariaDB projects were not affected by the migration issue.

---

<br>

## 📘 Documentation

Everything is documented in the user guide:  
👉 [https://chapmancbvcu.github.io/chappy-php-starter/](https://chapmancbvcu.github.io/chappy-php-starter/)

<br>

---

Thank you to everyone testing, building, and exploring Chappy v4!
