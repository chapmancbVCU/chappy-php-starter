---
layout: post
title:  "Version 4.2.4 Hot Fix!"
date:   2026-12-24 21:00:00 -0500
categories: hotfix
---
---

**Hotfix 4.2.4**

> ⚠️ **Upgrade before you run feature tests.**  In earlier versions, feature tests could delete the data in your application's database.

---

### Who is affected
Projects that run tests extending `ApplicationTestCase` without a separate test database in `.env.testing` or `phpunit.xml`.  In this case, tests used the database in your `.env` file and dropped its tables.  The tests could still pass, so check your data if you ran them this way.

### What to do
Update the framework:
```bash
composer update chappy-php/chappy-php-framework
```

If you are unable to upgrade right away, set `DB_CONNECTION` to `sqlite` and `DB_DATABASE` to `:memory:` in your `phpunit.xml` file.

---

### Added
- `Shell::setFlags()` adds a command line flag to an array of arguments.

### Fixed
- Database settings for tests no longer come from your `.env` file.
- Feature tests do not run if they are set to use the database in your `.env` file.
- Feature tests do not run if only `DB_CONNECTION` or `DB_DATABASE` is set for tests.  When only `DB_CONNECTION=sqlite` is set, an in-memory database is used.
- Resolved issue where feature tests returned a 404 for controllers provided by the framework, such as the home page.

### Changed
- Tests use an in-memory SQLite database when nothing is configured.  This requires the SQLite extension for PHP.
- If your tests relied on the database in your `.env` file, configure a separate one in `.env.testing` or `phpunit.xml`.

### Documentation
- Added a section about protecting your data to the unit test configuration guide.
- Added `setFlags()` to the Shell guide.
- Updated how controllers are found in feature tests.

---

Thank you to everyone testing, building, and exploring Chappy v4!
