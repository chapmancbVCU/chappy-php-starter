---
layout: post
title:  "Version 4.4.0 Release Notes!"
date:   2026-12-26 14:00:00 -0500
categories: release
---
---

🎉 **Version 4.4.0 of the Chappy PHP Framework is here!**

This release helps you automate programs that ask questions.  Your commands can answer prompts, including password prompts from programs such as `ssh` and `sudo`, and wait until a background command is ready.

---

### Added
- `Shell::expect()` answers a prompt when it appears in the output of a command.
  - Use a closure to provide the answer only when it is needed.
  - Set `secret` to true to hide the answer in logs and messages.
- `waitUntil()` waits for a command started with `Shell::start()` to be ready, such as a server that needs time to start.
- `ShellResult::unansweredPrompt()` tells you which prompt a command was likely waiting on when it timed out.
- `Shell::fake()` records the prompts and answers set with `expect()`.

### Changed
- A question that times out now exits with a status of 1 instead of 0.  Scripts, queue jobs, and other commands can now tell that it failed.
- A blank answer to `prompt()` now shows a message and exits with a status of 1 instead of 0.  Prompts that use the `required` validator still ask again.

### Fixed
- `prompt()` accepts `0` as an answer.  Previously, it ended the command.

### Good to Know
- `Shell::expect()` requires Linux with `bash` and `setsid`.
- `Shell::expect()` works with `run()`, but not with `start()`, `input()`, or `interactive()`.
- Each answer is only sent once, so a rejected password is not tried again.
- The timeout for a question only works in a terminal.  It has no effect when input is piped to the command.

### Documentation
- Added a section about answering prompts and a description of `waitUntil()` to the Shell guide.
- Updated the guides for `FrameworkQuestion` and `prompt()` to describe the new exit status.

---

<br>

## 📘 Documentation

Everything is documented in the user guide:  
👉 [https://chapmancbvcu.github.io/chappy-php-starter/](https://chapmancbvcu.github.io/chappy-php-starter/)

<br>

---

Thank you to everyone testing, building, and exploring Chappy v4!
