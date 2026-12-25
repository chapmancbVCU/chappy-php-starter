---
layout: post
title:  "Version 4.3.0 Release Notes!"
date:   2026-12-25 13:00:00 -0500
categories: release
---
---

🎉 **Version 4.3.0 of the Chappy PHP Framework is here!**

This release makes it easier to run external programs from your application.  You can keep your scripts with your project, and run commands in the background while you report progress or cancel them.

---

### Added
- `make:script` command generates a script that is ready to run in `app/Scripts`.  Bash, PHP, and Python scripts are supported.
- `script:run` command runs a script.  Use `--param` to pass values to it.
- `--category` option for both commands to organize scripts into sub-directories.
- `Shell::start()` runs a command in the background.  Use it to:
  - Report progress with `latestOutput()`
  - Cancel a command with `stop()`
  - Run several commands at once
- `ShellResult::stopped()` tells you if a command was cancelled.
- `Shell::fake()` supports commands that run in the background.

### Good to Know
- A command started with `Shell::start()` is stopped when PHP exits.  Use a queue job for long tasks that begin with a web request.
- Values from your `.env` file are not available to scripts.

### Documentation
- Added sections about scripts and running commands in the background to the Shell guide.
- Added `make:script` and `script:run` to the list of console commands.

---

<br>

## 📘 Documentation

Everything is documented in the user guide:  
👉 [https://chapmancbvcu.github.io/chappy-php-starter/](https://chapmancbvcu.github.io/chappy-php-starter/)

<br>

---

Thank you to everyone testing, building, and exploring Chappy v4!
