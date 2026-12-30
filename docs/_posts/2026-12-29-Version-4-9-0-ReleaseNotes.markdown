---
layout: post
title:  "Version 4.9.0 Release Notes!"
date:   2026-12-29 19:30:00 -0500
categories: release
---
---

🎉 **Version 4.9.0 of the Chappy PHP Framework is here!**

This release makes it easier to assign ACLs, and fixes a security issue with usernames.

---

## 🔒 Security
A new user could receive the access of an ACL by choosing its name as their username.  This only affects projects where people can register and `acl.json` has an entry that is all lowercase, such as `editor`.  `Admin` and `DBInspector` are not affected.

- New users can no longer choose a username that matches an entry in `acl.json`.
- **If you have a lowercase entry, check your `users` table for a matching username.**  The update does not change existing users.
- If you use `acl.json` to give access to one user by name, add the entry after they register.

---

## ✨ New Features

### ACLs for the first user
Choose the ACLs that the first user receives in `config/auth.php`, so that you don't have to assign them again after you refresh the database:
```php
'first_user_acls' => ['Admin', 'DBInspector', 'Streamer'],
```
Existing projects keep the current behavior until you add this setting.

### Managing ACLs from the command line
```bash
php console user:acl chad --add=Streamer
```
You can also use this to change your own ACLs, or restore access when there are no administrators.

### Console
The console displays the name and version of the framework.

---

## 🐛 Fixed
- Administrators with more than one ACL, such as the first user, can no longer be deleted from the dashboard.  Remove their `Admin` ACL first.

---

## ⬆️ Updating
```bash
composer update chappy-php/chappy-php-framework
```

To display the version in the console of an existing project, change this line in the `console` file:
```php
$app = new Application("Chappy PHP:", Config::get('config.version'));
```
Add `use Core\Lib\Utilities\Config;` at the top if it is missing.

---

<br>

## 📘 Documentation

Everything is documented in the user guide:  
👉 [https://chapmancbvcu.github.io/chappy-php-starter/](https://chapmancbvcu.github.io/chappy-php-starter/)

<br>

---

Thank you to everyone testing, building, and exploring Chappy v4!
