---
layout: default
title: "Console"
nav_order: 6
has_children: true
---

# Console
## Table of contents
1. [Overview](#overview)
2. [When to Use the Console](#when-to-use)
3. [Summary of Available Commands](#summary-of-available-commands)
    * A. [Generators](#generators)  
    * B. [Migrations & Seeders](#migrations)  
    * C. [Local Servers](#local-servers)
    * D. [Notifications](#notifications)
    * E. [Queue](#queue)
    * F. [Testing](#testing)  
    * G. [Tools](#tools) 
    * H. [React](#react)
    * I. [Vitest](#vitest)
4. [Building Your Own Command](#build-command)
5. [Command Helpers](#command-helpers)
6. [Tools](#tools-class)
    * A. [border()](#border)
    * B. [createDirWithPrompt()](#dir-with-prompt)
    * C. [isFailure()](#is-failure)
    * D. [isProduction()](#is-production)
    * E. [pathExists()](#path-exists)
    * E. [writeFile()](#write-file)
7. [ConsoleLogger::log()](#log)
8. [ConsoleIO Trait](#console-io-trait)
    * A. [getArgument()](#get-argument)
    * B. [getOption()](#get-option)
    * C. [hasOption()](#has-option)
<br>

## 1. Overview <a id="overview"></a>
The Chappy.php framework includes a built-in **command-line interface (CLI)** for managing routine development tasks such as generating files, running tests, seeding the database, and launching local servers.  Check out Symfony's Console component [page](https://symfony.com/doc/current/console.html) for additional documentation.  

You can run a console command following the following syntax:

```sh
php console ${command_name} ${argument}
```

An example of a command that requires arguments is demonstrated below:

```sh
php console test Test
```

Where Test is the name of the file containing the test. Typing php console in the command line at project root will display all of the available commands. Each of the supported commands will be covered in their respective sections in this user guide.

If there is a command you would like for us to support you can submit an issue [here](https://github.com/chapmancbVCU/chappy-php-framework/issues).

<br>

**ConsoleCommand class**
The parent `CommandConsole` class has two instance variables for `InputInterface` and `OutputInterface` called `$input` and `$output`.  Both can be accessed with the `$this` keyword.

When using the `FrameworkQuestion` wrappers within the `Console` class you can use the `$this->question()` function to populate the expected `InputInterface` and `OutputInterface` parameters for the `QuestionHelper::ask` function.

<br>

## 2. When to Use the Console <a id="when-to-use"></a>
The console is ideal for:
- Generating boilerplate (models, controllers, views, etc.)
- Running migrations and seeders
- Executing unit tests
- Serving the app locally (via PHP)
- Creating custom tools for automation

<br>

## 3. Summary of Available Commands <a id="summary-of-available-commands"></a>
You can list all available commands at any time by running:

```sh
php console
```

<br>

### A. Generators <a id="generators"></a>

**Generate namespace**

| Command | Description | Arguments |
|:-------:|-------------|-----------|
| `generate:admin` | Generates admin dashboard controllers and views. | `--react` |
| `generate:admin:controller` | Generates admin dashboard controller. | `--react` |
| `generate:admin:view` | Generates admin dashboard views. | `--react` |
| `generate:auth` | Generates auth controllers and views. | `--react` |
| `generate:auth:controller` | Generates auth controller. | `--react` |
| `generate:auth:views` | Generates auth views. | `--react` |
| `generate:home` | Generates home controllers and views. | `--react` |
| `generate:home:controller` | Generates home controller. | `--react` |
| `generate:home:view` | Generates home index view. | `--react` |
| `generate:profile` | Generates profile controllers and views. | `--react` |
| `generate:profile:controller` | Generates profile controller. | `--react` |
| `generate:profile:views` | Generates profile views.| `--react` |

<br>

**Kit namespace**

| Command | Description | Arguments |
|:-------:|-------------|-----------|
| `kit:php` | Generates PHP based experience. | |
| `kit:react` | Generates PHP based experience. | |

<br>

**Make namespace**

| Command | Description | Arguments |
|:-------:|-------------|-----------|
| [`make:acl`](layouts#menu-acls) | Generates a new menu_acl json file | |
| [`make:command`](console#build-command) | Generates a new command class | |
| [`make:command:helper`](console#command-helpers) | Generates helper class that supports console commands | |
| [`make:component`](components) | Generates component based on flags that are set | [`--card`](components#card), <br>[`--form`](components#form), <br>[`--table`](components#table)|
| [`make:controller`](controllers#creating-a-controller) | Generates a new controller class | [`--layout`](controllers#creating-a-controller), <br>[`--resource`](controllers#creating-a-controller) |
| [`make:css`](views#make-css) | Generates a new CSS file | |
| [`make:email`](email#templates-and-layouts) | Generates a file for an E-mail | |
| [`make:email:layout`](email#templates-and-layouts) | Generates an E-mail template | |
| [`make:event`](events#creating) | Generates a new Event class | [`--queue`](events#create-queued-event) |
| [`make:factory`](factories#factory-class) | Creates a new factory class | |
| [`make:job`](queue#job-class) | Generates a new job class | |
| [`make:layout`](layouts#build-layout) | Generates a new layout | [`--menu`](layouts#menus), <br>[`--menu-acl`](layouts#menu-acls) |
| [`make:listener`](events#event-flag) | Generates new listener class | [`--event`](events#event-flag), <br>[`--queue`](events#create-queued-listener) |
| [`make:mailer`](email#custom-mailers) | Generates a new custom mailer class | |
| [`make:menu`](layouts#menus) | Generates a new menu file | |
| [`make:migration`](database_operations#creating-a-new-table) | Generates a Database Migration | [`--update`](database_operations#updating-an-existing-table), <br>[`--rename`](database_operations#renaming-an-existing-table) |
| [`make:model`](models#overview) | Generates a new model file | [`--upload`](uploads#model-setup) |
| [`make:notification`](notifications#writing-a-notification) | Generates a new notification class | [`--channels`](notifications#notification-class) |
| [`make:provider`](events#make-provider) | Generates a new event service provider class | |
| [`make:schedule`](schedule#create) | Generates the class that defines scheduled tasks | |
| [`make:script`](shell#scripts) | Generates a new script in `app/Scripts` | [`--category`](shell#scripts) |
| [`make:seeder`](database_seeders#seeder-class) | Creates a new database seeder class | [`--factory`](database_seeders#seeder-class) |
| [`make:service`](services#user-services) | Generates a new service class | |
| [`make:test`](php_unit#creating-tests) | Generates a new test class | [`--feature`](php_unit#creating-tests) |
| [`make:test:builder`](unit_tests_api#test-builder) | Generates a new test builder class | |
| [`make:test:runner`](unit_tests_api#test-runner)  | Generates a new test runner class | |
| [`make:validator`](server_side_validation#custom_validators) | Generates a new custom form validator class | |
| [`make:view`](views#make-views) | Create a new view | |
| [`make:widget`](widgets#overview) | Creates a new widget| |

<br>

### B. Migrations & Seeders <a id="migrations"></a>

| Command | Description | Arguments |
|:-------:|-------------|-----------|
| [`db:backup`](database_operations#backup) | Creates a compressed backup of the database | [`--keep`](database_operations#backup), <br>[`--path`](database_operations#backup) |
| [`migrate`](database_operations#overview) | Runs a Database Migration | [`--seed`](database_operations#overview), <br>[`--seeder`](database_operations#overview)|
| [`migrate:drop:all`](database_operations#drop-all) | Drops all database tables | |
| [`migrate:fresh`](database_operations#migrate-fresh) | Drops all tables and performs migration | [`--seed`](database_operations#migrate-fresh), <br>[`--seeder`](database_operations#migrate-fresh)|
| [`migrate:restore`](database_operations#overview) | Restores built-in migrations.  Choose any combination of flags to restore just those migration files. | `--acl`, <br>`--email_attachments`, <br>`--migrations`, <br>`--profile_images`, <br>`--user_sessions`, <br>`--users`, <br>`--notification`, <br>`--queue` |
| [`migrate:refresh`](database_operations#migrate-refresh) | Drops all tables with down function and runs a Database Migration | [`--seed`](database_operations#migrate-refresh), <br>[`--step`](database_operations#migrate-refresh), <br>[`--seeder`](database_operations#migrate-refresh)|
| [`migrate:rollback`](database_operations#rollback) | Performs rollback operation | [`--step`](database_operations#rollback), <br>[`--batch`](database_operations#rollback) | 
| [`migrate:status`](database_operations#status) | Reports status of migrations | |
| [`seed:run`](database_seeders#running-seeder) | Runs database seeders | [`--seeder`](database_seeders#seeder-flag) |

<br>

### C. Local Servers <a id="local-servers"></a>

| Command | Description | Arguments |
|:-------:|-------------|-----------|
| `serve` | Runs local PHP standalone server | `--host`, `--port` |
| `serve:api` | Locally serves API using built in PHP server | `--host`, `--port` |
| `serve:docs` | Locally serves jekyll based user guide | `--host`, `--port` |

Each of these commands can accept the following flags:
- `--host` - Hostname or ipaddress
- `--port` - Overrides default port; When running `serve` with the `--port` flag make sure you update your `.env` file.

<br>

### D. Notifications <a id="notifications"></a>

| Command | Description | Arguments |
|:-------:|-------------|-----------|
| [`notifications:migration`](notifications#notification-migration) | Creates new migration for the notifications table | |
| [`notifications:prune`](notifications#notification-prune) | Prunes table base on value older than days set | [`--days`](notifications#notification-prune) |
| [`notifications:test`](notifications#cli-commands) | Tests a notification through specified channels | [`--user`](notifications#cli-commands), <br>[`--channels`](notifications#cli-commands), <br>[`--dry-run`](notifications#cli-commands), <br>[`--with`](notifications#cli-commands) | 

<br>

### E. Queue <a id="queue"></a>

| Command | Description | Arguments |
|:-------:|-------------|-----------|
| [`queue:migration`](queue#migration) | Creates new migration for queue table | |
| [`queue:release`](queue#interrupted) | Makes a reserved job available again | [`--force`](queue#interrupted) |
| [`queue:reserved`](queue#interrupted) | Lists jobs that were started and have not finished | |
| [`queue:worker`](queue#worker) | Starts a new queue worker | [`--once`](queue#worker), <br>[`--max`](queue#worker), <br>[`--queue`](queue#worker) |

<br>

### F. Testing <a id="testing"></a>

| Command | Description | Arguments |
|:-------:|-------------|-----------|
| [`test`](php_unit#running-tests) | Performs a phpunit test | [`--feature`](php_unit#test-suite), <br>[`--unit`](php_unit#test-suite), <br>[`--coverage`](php_unit#coverage), <br>[`--debug`](php_unit#display-flags), <br>[`--display-depreciations`](php_unit#display-flags), <br>[`--display-errors`](php_unit#display-flags), <br>[`--display-incomplete`](php_unit#display-flags), <br>[`--display-skipped`](php_unit#display-flags), <br>[`--fail-on-complete`](php_unit#display-flags), <br>[`--fail-on-risky`](php_unit#display-flags), <br>[`--testdox`](php_unit#display-flags), <br>[`--random-order`](php_unit#behavior-flags), <br>[`--reverse-order`](php_unit#behavior-flags), <br>[`--stop-on-error`](php_unit#behavior-flags), <br>[`--stop-on-failure`](php_unit#behavior-flags), <br>[`--stop-on-incomplete`](php_unit#behavior-flags), <br>[`--stop-on-risky`](php_unit#behavior-flags), <br>[`--stop-on-skipped`](php_unit#behavior-flags), <br>[`--stop-on-warning`](php_unit#behavior-flags) |
| [`tinker`](tinker#startup) | Launches tinker shell | |

<br>

### G. Tools <a id="tools"></a>

| Command | Description | Arguments |
|:-------:|-------------|-----------|
| [`log:clear`](debugging_and_logs#clear-logs) | Deletes existing log file | |
| [`log:show`](debugging_and_logs#show-logs) | Shows tail end contents of a log file | `--number`, <br>`--wait` |
| [`schedule:list`](schedule#checking) | Lists scheduled tasks and when they run | |
| [`schedule:run`](schedule#cron) | Runs the scheduled tasks that are due | [`--task`](schedule#checking) |
| [`script:run`](shell#scripts) | Runs a script from `app/Scripts` | [`--category`](shell#scripts), <br>[`--param`](shell#scripts) |
| [`user:acl`](access_control_levels#user-acl) | Displays, adds, and removes the ACLs of a user | [`--add`](access_control_levels#user-acl), <br>[`--remove`](access_control_levels#user-acl) |
| `tools:rm-profile-images` | Removes all profile images | |
| `dev:composer` | Deploys development scripts for switching between local and remote framework repo.  Use `--win` flag to generate `.bat` version of file. | `--win` |

<br>

### H. React <a id="react"></a>

| Command | Description | Arguments |
|:-------:|-------------|-----------|
| [`react:auth`](controllers_and_views#view-commands) | Generates page components for the auth controller | |
| [`react:component`](controllers_and_views#view-commands) | Generates a react component | [`--named`](controllers_and_views#view-commands) | 
| [`react:error`](controllers_and_views#view-commands) | Restores error/NotFound.jsx page component | |
| [`react:home`](controllers_and_views#view-commands) | Generates Index.jsx page component for the home controller | |
| [`react:hook`](react_utils#overview) | Generates a new React.js hook file | |
| [`react:page`](controllers_and_views#view-commands) | Generates a new react component for views | |
| [`react:profile`](controllers_and_views#view-commands) | Generates page components for the profile controller |  |
| [`react:util`](react_utils#overview) | Generates a JavaScript utility file to support React.js | |

<br>

### I. Vitest <a id="vitest"></a>

| Command | Description | Arguments |
|:-------:|-------------|-----------|
| [`react:make:test`](vitest#creating-tests) | Generates a new test case file | `--component`, <br> `--unit`, <br> `--view` |
| [`react:test`](vitest#running-tests) | Performs Vitest unit tests | `--component`, <br> `--unit`, <br> `--view` |

<br>

## 4. Building Your Own Command <a id="build-command"></a>
Generating your own command is easy.  We will make a fake command called Foo as an example.  Simply run the following in your terminal under project root:

```sh
php console make:command Foo
```

The output of this command will be a file called `FooCommand.php` and will be located under `app/Console/Commands`.  The console application will throw an error until you set the name of the command.  The resulting file is shown below:

```php
namespace App\Console\Commands;
 
use Console\ConsoleCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

/**
 * Undocumented class
 */
class FooCommand extends ConsoleCommand {
    /**
     * Configures the command.
     *
     * @return void
     */
    protected function configure(): void
    {
        $this->setName('my-command');
    }

    /**
     * Executes the command
     *
     * @return int A value that indicates success, invalid, or failure.
     */
    protected function handle(): int
    {
        //
    }
}
```

Everything you need to build your own command is included in this file.  All relevant imports are listed at the top.  Each command you create contains two functions.  The configure function is where everything gets setup and the execute function performs actions associated with the command.

The parent `CommandConsole` class has two instance variables for `InputInterface` and `OutputInterface` called `$input` and `$output`.  Both can be accessed with the `$this` keyword.

<br>

## 5. Command Helpers <a id="command-helpers"></a>
Since this framework is fully Object-Oriented you can generate helper files to modularize tasks that need to be used across multiple commands.  Helpers can be found at `app\Console\Helpers`.

You can build your own command helper class by running the `make:command:helper` command.  Let's create a FooHelper class by running the following:

```sh
php console make:command:helper FooHelper
```

Once your run this command the file generated will look as follows:

```php
namespace App\Console\Helpers;

use Symfony\Component\Console\Command\Command;

/**
 * 
 */
class FooHelper {

}
```

When adding function we usually create those that are static.  We rarely need to create a new instance of a helper class so a constructor is not included in the output.

<br>

## 6. Tools <a id="tools-class"></a>
Tools is a command helper class that contains functions that are commonly used with other commands.  To use the tools class simply used the following use statement:

```php
use Console\Helpers\Tools;
```
<br>

### A. `border()` <a id="border"></a>
The border prints a dashed line.

<br>

### B. `createDirWithPrompt()` <a id="dir-with-prompt"></a>
Creates a directory.  It checks if it already exists.  If not, user is asked to confirm the want to create a new directory.

**Parameters**

- `string $directory` - The full path for the directory to be created.
- `InputInterface $cmdInput` - The Symfony InputInterface object.
- `OutputInterface $cmdOutput` - The Symfony OutputInterface object.

**Returns**
- `array` - An array containing the contents of the $inputName variable.
- `int` - A value that indicates success, invalid, or failure.

**Example** 
```php
$directory = View::VIEW_PATH.$viewArray[0];
$isDirMade = Tools::createDirWithPrompt($directory, $input, $output);
if($isDirMade == Command::FAILURE) return Command::FAILURE;
```

In the above example we use the result of this function's call to test if there is a failure.  In this case we return Command::FAILURE.

<br>

### C. `isFailure()` <a id="is-failure"></a>
Checks if parameter provided is equal to Command::FAILURE.

**Parameter**
- `mixed $param` - The value to be tested.

**Returns**
- `bool` - True if value is equal to Command::FAILURE.  Otherwise, we return false.

<br>

### D. `isFailure()` <a id="is-production"></a>
Checks if application is in production mode.

**Returns**
- `bool` - True if in production, otherwise we return false.

<br>

### E. `pathExists()` <a id="path-exists"></a>
Tests if a path exits and creates it if necessary.

**Parameters**
- `string $path` - The path to check if it exists.
- `int $permissions` - The permissions for the directory.
- `bool $recursive` - Optional.  Specifies if the recursive mode is set.
     
<br>

### F. `writeFile()` <a id="write-file"></a>
The writeFile function is what we used when we need to dump contents of a command to a file.  We use this for commands such as making controllers, models, and migrations.  

Here is an example call to this function for generating a new menu_acl json file.

```php
public static function makeMenuAcl(InputInterface $input): int {
    $menuName = $input->getArgument('acl-name');
    return Tools::writeFile(
        ROOT.DS.'app'.DS.strtolower($menuName)."_menu_acl.json",
        self::menuAcl($menuName),
        "Menu file"
    );
}
```

Since we need to name this file we grab the argument provided when running the command in the console.  The writeFile function contains the following arguments:
1. $path - Where the file will be written
2. $content - The contents of the file to be created
3. $name The name of the file, class, or other relevant information.

Use `DS` instead of `/` or `\` for cross-platform compatibility.

We return an integer to indicate success, invalid, or failure.

The path will usually contain the name variable, in this case, the name of the menu.  We always use the DIRECTORY_SEPARATOR (DS) constant instead of forward or backward slashes to ensure compatibility across different operating systems.

The `self::menuAcl($menuName)` calls a function that generates the content.  We prefer to use a separate function for the content to make the code clean and more maintainable.  

The third argument is used to populate the message that gets printed out to the terminal.  In the case the messages will be `Menu file successfully created` when file write is successful and `Menu file already exists` if the file already exists.

<br>

## 7. `ConsoleLoggerLogger::log` <a id="log"></a>
The `ConsoleLogger::log()` function is used to present to the user logging information.  The following is an example of how to call this function:

```php
ConsoleLogger::log("My message", ConsoleLogger::INFO, ConsoleLogger::BG_RED, ConsoleLogger::TEXT_WHITE);
```

This function can be called using the `console()` global using the same parameters.

The frequency of the output for various severity levels depends on the value of the `LOGGING` environmental variable in the `.env` file.  If the level is set to `notice` then logging set to a lower level are ignored.

**Parameters**

- `string $message` - The message we want to show.
- `string $level` - The level of severity for log file.  The valid levels are `info`, `debug`, `warning`, `error`, `critical`, `alert`, and `emergency`.
- `string $background` - The background color.  This function supports `black`, `red`, `green`, `yellow`, `blue`, `magenta`, `cyan`, and `light-grey.
- `string $text` - The color of the text.  This function supports `black`, `white`, `dark-grey`, `red`, `green`, `brown`, `blue`, `magenta`, `cyan`, `light-cyan`, `light-grey`, `light-red`, `light green`, `light-blue`, and `light-magenta`.

We usually don't use the fourth argument since it may sometimes be ignored especially if you are using the terminal that comes with Visual Studio Code.

<br>

**Globals**

Global functions for console logging are also available based on severity level.

- `console_emergency($message)` - Prints emergency message with red background.
- `console_alert($message)` - Prints alert message with red background.
- `console_critical($message)` - Prints critical message with magenta background.
- `console_error($message)` - Prints error message with red background.
- `console_warning($message)` - Prints warning message with yellow background.
- `console_notice($message)` - Prints notice message with cyan background.
- `console_info($message)` - Prints info message with green background.
- `console_debug($message)` - Prints debug message with blue background.

<br>

**The standard Logger Alert Levels (Based on PSR-3)**

| Severity Level | Description |
|:-------:|-------------|
| `Logger::EMERGENCY` | System is unusable (e.g., database crash, critical application failure). |
| `Logger::ALERT` | Immediate action required (e.g., entire system down, security breach). |
| `Logger::CRITICAL` | Critical errors (e.g., service failures, unexpected shutdowns). |
| `Logger::ERROR` | Application errors (e.g., exceptions, failed transactions, runtime errors). |
| `Logger::WARNING` | Warning messages (e.g., deprecated features, high memory usage). |
| `Logger::NOTICE` | Normal but significant events (e.g., config changes, recoverable issues). |
| `Logger::INFO` | Informational messages (e.g., user logins, API requests, background jobs). |
| `Logger::DEBUG` | Debugging details (e.g., variables, performance metrics). |

A `LoggerLevelException` is thrown if the `$level` parameter does not match a supported Logger Alert Level.

The following is a list of supported background colors (`const`):
1. `ConsoleLogger::BG_BLACK`
2. `ConsoleLogger::BG_RED`
3. `ConsoleLogger::BG_GREEN`
4. `ConsoleLogger::BG_YELLOW`
5. `ConsoleLogger::BG_BLUE`
6. `ConsoleLogger::BG_MAGENTA`
7. `ConsoleLogger::BG_CYAN`
8. `ConsoleLogger::BG_LIGHT_GREY`

The following text colors are supported (`const`):
1. `ConsoleLogger::TEXT_BLACK`
2. `ConsoleLogger::TEXT_WHITE`
3. `ConsoleLogger::TEXT_DARK_GREY`
4. `ConsoleLogger::TEXT_RED`
5. `ConsoleLogger::TEXT_GREEN`
6. `ConsoleLogger::TEXT_BROWN`
7. `ConsoleLogger::TEXT_YELLOW`
8. `ConsoleLogger::TEXT_BLUE`
9. `ConsoleLogger::TEXT_MAGENTA`
10. `ConsoleLogger::TEXT_CYAN`
11. `ConsoleLogger::TEXT_LIGHT_CYAN`
12. `ConsoleLogger::TEXT_LIGHT_GREY`
13. `ConsoleLogger::TEXT_LIGHT_RED`
14. `ConsoleLogger::TEXT_LIGHT_GREEN`
15. `ConsoleLogger::TEXT_LIGHT_BLUE`
16. `ConsoleLogger::TEXT_LIGHT_MAGENTA`

**Failure Modes**

Relevant output will be provided if incorrect levels or colors for background and text are provided.

<br>

## 8. ConsoleIO Trait <a id="console-io-trait"></a>
The ConsoleIO Trait contains 3 wrapper functions that is used by the `CommandConsole` class.

### A. `getArgument()` <a id="get-argument"></a>
Wrapper for InputInterface::getArgument function.

Parameter:
- `mixed $argument` - The argument.

Returns:
- `mixed`- The value for the argument.

<br>

### B. `getOption()` <a id="get-option"></a>
Wrapper for InputInterface::getOption function.

Parameter:
- `mixed $option` - The option.

Returns:
- `mixed`- The value for the option.

<br>

### C. `hasOption()` <a id="has-option"></a>
Wrapper for InputInterface::hasOption function.

Parameter:
- `string $name` - The name for the option.

Returns:
- `bool` - True if it exists, otherwise false.