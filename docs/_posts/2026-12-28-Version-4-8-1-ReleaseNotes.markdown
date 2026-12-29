---
layout: post
title:  "Version 4.8.1 Release Notes!"
date:   2026-12-28 19:00:00 -0500
categories: release
---
---

🎉 **Version 4.8.1 of the Chappy PHP Framework is here!**

This release fixes three bugs.

---

## 🐛 Fixed

### Setting a field to null
`save()` now saves a field that was changed to null.  Previously, it returned true but kept the old value.

- Columns that were not loaded, and null fields in new records, are still left out.
- **If the column does not allow null, the database now reports an error.**  Previously, the change was ignored.  Use `unset()` to leave a field out of an update.

### Files that are too large for the server
Forms now display a message when a file is larger than `upload_max_filesize`.  Previously, this was treated as if no file was chosen.

### Permissions for .env
Setup no longer makes `.env` readable by every user on the server.  Composer does not change existing projects, so run this one time in each of them:
```bash
sudo chgrp www-data .env
sudo chmod 640 .env
```
Use the group that your web server runs as.  On Rocky Linux, this is usually `apache`.

---

## ⬆️ Updating
```bash
composer update chappy-php/chappy-php-framework
```

---

<br>

## 📘 Documentation

Everything is documented in the user guide:  
👉 [https://chapmancbvcu.github.io/chappy-php-starter/](https://chapmancbvcu.github.io/chappy-php-starter/)

<br>

---

Thank you to everyone testing, building, and exploring Chappy v4!
