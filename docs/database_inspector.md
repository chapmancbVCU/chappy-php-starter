---
layout: default
title: "Database Inspector"
parent: "Administration"
nav_order: 1
---

# Database Inspector
## Table of contents
1. [Overview](#overview)
2. [Enabling the Inspector](#enabling)
3. [Granting Access](#granting-access)
4. [Adding a Menu Link](#menu-link)
5. [Pages](#pages)
6. [Masked Columns](#masked-columns)
7. [Excluded Tables](#excluded-tables)
8. [Read-Only Connection (Recommended)](#read-only-connection)
9. [Audit Logging](#audit-logging)
10. [Configuration Reference](#config-reference)
11. [Security Notes](#security-notes)
12. [See Also](#see-also)

<br>

## 1. Overview <a id="overview"></a>
The Database Inspector is a read-only view of your application's database, built into the administration area.  It lets you check what a migration actually did or look at a few rows without leaving the browser or opening a separate database client.  Authorized users can:
1. View a list of tables with estimated row counts and sizes
2. View a table's columns, indexes, and foreign keys
3. See which model class is backed by a table
4. See which migrations created or changed a table
5. Browse, search, and sort a table's rows
6. See which migrations have run and which are pending

The inspector is **inspection only**.  It has no forms, no POST routes, and no SQL console.  Use migrations, seeders, and the [Console](console) for anything that changes data.

It supports MySQL, MariaDB, and SQLite.

> ⚠️ **Security Tip:** The inspector is disabled by default and refuses to run when `APP_ENV=production` unless you explicitly allow it.  Even read-only access to raw tables is sensitive.  Grant it to as few users as possible.

<br>

## 2. Enabling the Inspector <a id="enabling"></a>
Add the following to your `.env` file:

```bash
DB_INSPECTOR_ENABLED=true
```

That is enough for local development.  To run the inspector in production you must also set:

```bash
DB_INSPECTOR_ALLOW_IN_PRODUCTION=true
```

Two separate settings are required on purpose so that production access is always a deliberate choice.  When the inspector is disabled, every inspector URL redirects to the restricted access view.

All other options live in `config/db_inspector.php`.  See the [Configuration Reference](#config-reference) below.

<br>

## 3. Granting Access <a id="granting-access"></a>
The inspector uses its own controller, `DbinspectorController`, rather than actions on `AdmindashboardController`.  This means being an administrator does **not** automatically grant access to raw database tables.  Access is controlled by its own role in `acl.json`:

```json
{
    "Admin" : {
        "denied" : {},
        "Admindashboard" : ["*"]
    },
    "DBInspector" : {
        "denied" : {},
        "Dbinspector" : ["index", "table", "rows", "migrations"]
    }
}
```

To give a user access:
1. Add the `DBInspector` role to `acl.json` as shown above
2. Create the `DBInspector` ACL in the [Manage ACLs](administration#manage-acls) view
3. Assign the ACL to the user in the [Edit Details](administration#edit-details) view

A user can hold both `Admin` and `DBInspector`.  More about roles can be found in the [ACLs](access_control_levels) section of the user guide.

<br>

## 4. Adding a Menu Link <a id="menu-link"></a>
Add an entry to the Admin menu in `app/main_menu_acl.json`:

```json
"Admin" : {
    "Admin Dashboard" : "admindashboard/index",
    "Manage ACLS" : "admindashboard/manageACLs",
    "Attachments" : "admindashboard/attachments",
    "Queue Manager" : "admindashboard/queueManager",
    "Notifications" : "admindashboard/notifications",
    "Database" : "dbinspector/index"
}
```

Menu links are only rendered for users whose ACLs allow the destination, so administrators without the `DBInspector` role will not see this link.  More about menus can be found in the [Navigation Bar](nav_bar) section.

<br>

## 5. Pages <a id="pages"></a>
All pages are reached through `/dbinspector`.

| URL | Page | Description |
|-----|------|-------------|
| `/dbinspector` | Tables | List of tables with estimated rows, size, and (MySQL only) storage engine |
| `/dbinspector/table/{table}` | Schema | Columns, indexes, foreign keys, model class, and related migrations |
| `/dbinspector/rows/{table}` | Rows | Paginated, searchable, sortable row browser |
| `/dbinspector/migrations` | Migrations | Every migration file with its batch number or pending status |

<br>

**Tables**

Row counts come from the database engine's statistics, not `COUNT(*)`, so they stay fast on large tables but may be slightly off.  SQLite does not provide estimates, so its row and size columns show a dash.

<br>

**Schema**

Each column shows its type, whether it is nullable, its default value, and badges for:
- `PK` - Part of the primary key
- `auto` - Auto-incrementing
- `masked` - Values are hidden in the row browser (see [Masked Columns](#masked-columns))
- `FK` - Foreign key, with a link to the referenced table

The page also shows the model class mapped to the table, when one is found, and the migrations whose `Schema::create()`, `Schema::table()`, or `Schema::drop()` calls reference it.

<br>

**Rows**

The row browser uses the same [Pagination](pagination) and search/sort behavior as the administration dashboard's user list.
- Search matches text columns only (`varchar`, `text`, `json`, and so on).  The search box placeholder lists which columns are searched.
- Click a column header to sort.  Click it again to reverse the direction.
- `NULL` values are shown as a badge so they are not confused with empty strings.
- Long `text`, `blob`, and `json` values are truncated.

<br>

**Migrations**

Lists every file in `database/migrations/` in order.  Migrations that have run show their batch number.  Pending migrations are highlighted.  This page is read-only.  Run migrations from the [Console](console).

<br>

## 6. Masked Columns <a id="masked-columns"></a>
Some columns should never be displayed, even to trusted users.  Masked columns:
- Are never selected from the database
- Display as `••••••` in the row browser
- Cannot be searched or sorted on

The last point matters.  Allowing a `LIKE` search or `ORDER BY` on a password hash would let someone work out its value one character at a time, even though the value itself is never shown.

A column is masked when any of the following apply.

**1. Its name matches a pattern in `config/db_inspector.php`**

```php
'masked_columns' => [
    'password',
    '*password*',
    '*token*',
    '*secret*',
    'api_key',
    '*_key',
    'remember_*',
],
```

Patterns use shell-style wildcards and are not case sensitive.

**2. It is listed for its table in `masked_by_table`**

```php
'masked_by_table' => [
    'users' => ['confirm'],
],
```

**3. The table's model hides it**

The inspector reads the same `hidden` and `visible` constants your models already use to control JSON output.  For example, the `User` model declares:

```php
public const hidden = ['password', 'deleted', 'confirm', 'login_attempts'];
```

All four of those columns are masked automatically.  If a model declares `visible` instead, every column **not** in that list is masked.  This means a model that is safe to serialize to the browser is also safe to inspect, with no extra configuration.

Model classes are found by scanning the namespaces listed in `model_paths` and reading each model's `$_table` property.  Application models take priority over core models for the same table.

<br>

## 7. Excluded Tables <a id="excluded-tables"></a>
Excluded tables do not appear anywhere in the inspector:

```php
'excluded_tables' => [
    'sessions',
    'user_sessions',
    'password_resets',
    '*_tokens',
],
```

Requesting an excluded table by URL returns the same "Table not found" message as a table that does not exist.  This prevents the inspector from being used to discover which excluded tables are present.  Foreign keys and migrations that reference an excluded table show its name as plain text instead of a link.

<br>

## 8. Read-Only Connection (Recommended) <a id="read-only-connection"></a>
By default the inspector uses your application's main database connection.  The inspector never writes, but for an extra layer of protection you can give it a separate connection that **cannot** write, even if a future bug tried to.

**Step 1 - Create a read-only database user (MySQL / MariaDB)**

```sql
CREATE USER 'chappy_inspector'@'localhost' IDENTIFIED BY 'a-strong-password';
GRANT SELECT ON `your_database`.* TO 'chappy_inspector'@'localhost';
FLUSH PRIVILEGES;
```

**Step 2 - Add a connection to `config/database.php`**

```php
'mysql_inspector' => [
    'driver' => 'mysql',
    'host' => Env::get('DB_HOST') ?? '127.0.0.1',
    'port' => Env::get('DB_PORT') ?? '3306',
    'database' => Env::get('DB_DATABASE') ?? 'chappy-php',
    'username' => Env::get('DB_INSPECTOR_USERNAME') ?? 'chappy_inspector',
    'password' => Env::get('DB_INSPECTOR_PASSWORD') ?? '',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
    'strict' => true,
],
```

**Step 3 - Point the inspector at it in `.env`**

```bash
DB_INSPECTOR_CONNECTION=mysql_inspector
DB_INSPECTOR_USERNAME=chappy_inspector
DB_INSPECTOR_PASSWORD=a-strong-password
```

When a dedicated connection is configured, the inspector also:
- Marks the session read-only (`SET SESSION TRANSACTION READ ONLY`)
- Applies a statement timeout (`timeout_ms`, default 2000 ms) so a slow query cannot tie up the database

For SQLite, a dedicated connection opens the database file in read-only mode.  No separate user is needed.

> 💡 **Tip:** The read-only session setting and statement timeout are only applied to a dedicated connection.  When the inspector shares the main connection, those settings would also affect the rest of the request, so they are skipped.

<br>

## 9. Audit Logging <a id="audit-logging"></a>
Every page view is written to the application log at the `notice` level:

```
[db-inspector] user=admin action=rows table=users q="smith" ip=127.0.0.1
```

Each entry records the user, the page, the table, any search term, and the client IP address.

> ⚠️ **Note:** These entries are only written when the `LOGGING` value in your `.env` file is `info`, `debug`, or `notice`.  If you raise the log level in production (for example to `warning`), inspector activity will not be recorded.

More about logs can be found in the [Debugging and Logs](debugging_and_logs) section.

<br>

## 10. Configuration Reference <a id="config-reference"></a>
All settings are in `config/db_inspector.php`.

| Key | Default | Description |
|-----|---------|-------------|
| `enabled` | `false` | Master switch (`DB_INSPECTOR_ENABLED`) |
| `allow_in_production` | `false` | Required in addition to `enabled` when `APP_ENV=production` (`DB_INSPECTOR_ALLOW_IN_PRODUCTION`) |
| `connection` | `null` | Name of a connection in `config/database.php`.  `null` uses the main connection (`DB_INSPECTOR_CONNECTION`) |
| `timeout_ms` | `2000` | Statement timeout for a dedicated connection, in milliseconds |
| `page_size` | `25` | Rows per page in the row browser |
| `max_page_size` | `100` | Hard upper limit on rows per page |
| `truncate_at` | `200` | Characters shown for long `text`, `blob`, and `json` values |
| `excluded_tables` | see above | Tables hidden from the inspector (wildcards allowed) |
| `masked_columns` | see above | Column name patterns masked in every table |
| `masked_by_table` | `[]` | Extra masked columns per table |
| `model_paths` | App and Core models | Namespaces and directories scanned to map tables to models |

<br>

## 11. Security Notes <a id="security-notes"></a>
- **Keep it off in production unless you need it.**  Turning it on for a single debugging session and back off afterward is a reasonable pattern.
- **Grant the `DBInspector` role sparingly.**  Treat it like database credentials.
- **Use a read-only connection** when the inspector is enabled anywhere other than your own machine.
- **Mask by default.**  When adding a model with sensitive fields, declare `hidden` or `visible` on it.  This protects both API output and the inspector.
- **Check your web server configuration.**  The inspector's audit entries are written to the log files in `storage/logs/`.  Make sure your server does not serve that directory.

<br>

## 12. See Also <a id="see-also"></a>
- [Administration](administration)
- [Access Control Levels (ACLs)](access_control_levels)
- [Database Migrations and Operations](database_operations)
- [Models](models)
- [Pagination](pagination)
- [Debugging and Logs](debugging_and_logs)
