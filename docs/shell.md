---
layout: default
title: "Shell"
parent: "Console"
nav_order: 3
---

# Shell
## Table of contents
1. [Overview](#overview)
2. [Running Commands](#running-commands)
    * A. [Connecting Commands](#pipe)
    * B. [Saving Output to a File](#save-to)
3. [Options](#options)
4. [Working With Results](#results)
5. [Handling Failures](#failures)
6. [Displaying Output](#output)
7. [Interactive Commands](#interactive)
    * A. [Answering Prompts](#expect)
8. [Running in the Background](#background)
9. [Environment Variables](#env)
10. [Protecting Secrets](#redact)
11. [Using a Different Shell](#custom-shell)
12. [Scripts](#scripts)
13. [Testing](#testing)
    * A. [Faking Commands](#fake)
    * B. [Assertions](#assertions)

<br>

## 1. Overview <a id="overview"></a>
The `Shell` class runs external programs such as `git`, `npm`, or `ffmpeg`.  It is a wrapper for the [Symfony Process](https://symfony.com/doc/current/components/process.html) component.

```php
use Console\Shell\Shell;

$result = Shell::run(['git', 'status', '--short']);

if($result->successful()) {
    echo $result->output();
}
```

<br>

## 2. Running Commands <a id="running-commands"></a>
The `run()` function accepts an array or a string.

**Array (recommended)**

Each argument is escaped, so this is safe to use with values from users.
```php
Shell::run(['ls', '-l', $directory]);
```

**String**

The command is run by the operating system's shell.  Use this for features such as pipes and wildcards.
```php
Shell::run('ls *.txt | wc -l');
```

> ⚠️ **Warning:** Never place values from users in a string command.  They could be used to run other commands.

**Adding flags**

Use `setFlags()` to add a flag to an array of arguments.  Call it once for each flag.
```php
$args = ['ls'];
if($showHidden) $args = Shell::setFlags($args, 'all');

Shell::run(Shell::setFlags($args, 'l')); // ls --all -l
```

| Value | Flag |
|-------|------|
| `l` | `-l` |
| `all` | `--all` |
| `-la` | `-la` |
| Empty string | No flag is added. |

A value that starts with a dash is not changed.  Include the dash for combined flags, such as `-la`, and for programs that use one dash for long flags, such as `ffmpeg`.

To process output while the command is running, supply a callback as the second parameter:
```php
Shell::run(['npm', 'install'], function(string $type, string $text): void {
    echo $text; // $type is 'out' or 'err'
});
```

<br>

### A. Connecting Commands <a id="pipe"></a>
Use `pipe()` to send the output of each command to the next one.  Each command must be an array.
```php
$result = Shell::pipe([
    ['cat', $logFile],
    ['grep', 'ERROR'],
    ['sort']
]);
```

The result is only successful if every command is successful, and the failure message lists the ones that failed.  With a string such as `'mysqldump shop | gzip'`, only the last command is checked, so a failed backup can look like it worked.

Some programs fail for reasons that aren't errors.  For example, `grep` has an exit code of 1 when nothing matches, and a command can fail if the next one, such as `head`, stops reading early.

<br>

### B. Saving Output to a File <a id="save-to"></a>
Use `saveTo()` before `run()` or `pipe()` to send output directly to a file.  It works for output of any size, since the output is never loaded into PHP.
```php
Shell::saveTo('/srv/reports/errors.gz')
    ->pipe([['grep', 'ERROR', $logFile], ['gzip']])
    ->throw();
```

- The file is only created or replaced if the command is successful.
- The directory must exist.
- Only the user that ran the command can read the file.  Use the second parameter to change this, such as `saveTo($path, 0644)`.
- `output()` is empty since the output is in the file.

Both functions require `bash`, and can't be combined with `shell()`, `expect()`, or `interactive()`.  `saveTo()` also can't be used with `start()`.

<br>

## 3. Options <a id="options"></a>
Options can be chained in any order before calling `run()`.

```php
$result = Shell::path('/srv/media')
    ->timeout(300)
    ->quiet()
    ->run(['ffmpeg', '-i', 'input.mp4', 'output.webm']);
```

| Function | Description |
|----------|-------------|
| `path($cwd)` | Sets the working directory. |
| `env($env)` | Sets environment variables.  See [Environment Variables](#env). |
| `input($input)` | Sets text sent to the command's standard input. |
| `timeout($seconds)` | Sets the time limit.  The default is 60 seconds. |
| `forever()` | Removes the time limit. |
| `idleTimeout($seconds)` | Stops the command when it goes too long without producing output. |
| `expect($pattern, $answer, $secret)` | Answers a prompt.  See [Answering Prompts](#expect). |
| `interactive()` | Connects the command to the terminal.  See [Interactive Commands](#interactive). |
| `quiet()` | Turns off logging of the command. |
| `saveTo($path, $permissions)` | Saves output to a file.  See [Saving Output to a File](#save-to). |
| `redact(...$values)` | Hides values in logs and messages.  See [Protecting Secrets](#redact). |
| `shell($shellWrapper)` | Uses a different shell.  See [Using a Different Shell](#custom-shell). |

<br>

## 4. Working With Results <a id="results"></a>
The `run()` function returns a `ShellResult`.

| Function | Description |
|----------|-------------|
| `successful()` | True if the command finished with an exit code of 0. |
| `failed()` | True if the command failed, timed out, or was stopped by a signal. |
| `timedOut()` | True if the command exceeded its timeout or idle timeout. |
| `stopped()` | True if you stopped the command.  See [Running in the Background](#background). |
| `output()` | Text written to STDOUT. |
| `errorOutput()` | Text written to STDERR. |
| `exitCode()` | The exit code.  This is not meaningful when `timedOut()` is true. |
| `status()` | `Command::SUCCESS` or `Command::FAILURE`. |
| `duration()` | How long the command ran in seconds. |
| `unansweredPrompt()` | The prompt a command was likely waiting on when it timed out, or null.  See [Answering Prompts](#expect). |
| `command()` | The command, with redacted values hidden. |
| `failureMessage($maxLines)` | The reason for a failure followed by the last 20 lines from both STDOUT and STDERR.  Use `null` for all lines. |

Use `status()` to return the result from a console command:
```php
protected function handle(): int {
    return Shell::run(['npm', 'run', 'build'])->status();
}
```

<br>

## 5. Handling Failures <a id="failures"></a>
Commands that fail, time out, or are stopped by a signal return a failed result.  They do not throw an exception unless you ask for one with `throw()`:
```php
$output = Shell::run(['git', 'pull'])->throw()->output();
```

Use `throwIf()` to throw only for certain failures.  It accepts a boolean or a closure, and never throws for a successful command.
```php
Shell::run(['grep', 'error', 'app.log'])
    ->throwIf(fn($result) => $result->exitCode() > 1);
```

Both functions throw a `ShellException`.  The result is available from the exception:
```php
use Console\Shell\ShellException;

try {
    Shell::run(['git', 'pull'])->throw();
} catch(ShellException $e) {
    console_error($e->getMessage());
    $exitCode = $e->result->exitCode();
}
```

Mistakes in how a command is set up, such as a path that does not exist, always throw an exception.

<br>

## 6. Displaying Output <a id="output"></a>
Use `Shell::output()` to show a result in the console.  Failures include the reason along with any output.
```php
Shell::output(Shell::run(['git', 'status']));
```

Output is always shown regardless of the `LOGGING` value in your `.env` file.  When you provide a level, successful output is only shown if `LOGGING` allows that level:
```php
use Core\Lib\Logging\Logger;

Shell::output($result, Logger::DEBUG);
```

<br>

## 7. Interactive Commands <a id="interactive"></a>
Use `interactive()` for commands that ask questions or run until the user stops them.  Output appears live with colors, and `Ctrl+C` stops the command.
```php
return Shell::interactive()
    ->forever()
    ->run(['php', '-S', 'localhost:8000'])
    ->status();
```

Output goes directly to the terminal, so `output()` and `errorOutput()` are empty.  For the same reason, `interactive()` can't be combined with `idleTimeout()` or an output callback.

<br>

### A. Answering Prompts <a id="expect"></a>
Use `expect()` to answer prompts automatically.  Supply a regular expression for the prompt and the answer to send when it appears.
```php
Shell::expect('/Project name:/', 'demo')
    ->expect('/Overwrite.*\[y\/N\]/', 'y')
    ->expect('/Password:/', $password, secret: true)
    ->idleTimeout(10)
    ->run(['./install.sh'])
    ->throw();
```

Use a closure when the answer isn't known ahead of time.  It is only called if the prompt appears, and the time it takes does not count towards timeouts.
```php
Shell::expect('/password:/i', fn() => $this->question()->secret()->ask('Server password'), secret: true)
    ->run(['ssh', 'example.com', 'uptime']);
```

Things to know:
- **Each answer is used once**, so a rejected password isn't sent again.  If a prompt repeats, call `expect()` for each time it appears.
- Prompts can appear in any order, and answers for prompts that never appear are ignored.
- A prompt without an answer waits until the command times out.  Use `idleTimeout()` to stop sooner.  The failure message and `unansweredPrompt()` include the prompt.
- Set `secret` to true to hide an answer in logs and messages, the same as `redact()`.
- Questions asked with `FrameworkQuestion` end with `>`, so `/Name\s+>/` matches `ask('Name')`.  For `choice()`, match the last option in the list.
- It requires Linux with `bash` and `setsid`, and can't be combined with `input()`, `interactive()`, or `start()`.

The wording of prompts can change between versions of a program.  When a command has an option to skip prompts, such as `--no-interaction` or `-y`, use that instead.

<br>

## 8. Running in the Background <a id="background"></a>
The `run()` function waits for a command to finish.  Use `start()` to continue with other work while it runs.  This allows you to report progress, cancel a command, or run several at once.

```php
$process = Shell::forever()->start(['ffmpeg', '-i', $input, $output]);

while($process->running()) {
    if($this->wasCancelled()) $process->stop();
    usleep(500000);
}

$process->wait()->throw();
```

The options from this guide can be used before `start()`.  It returns a `RunningShell` with these functions:

| Function | Description |
|----------|-------------|
| `running()` | True while the command is running. |
| `wait()` | Waits for the command to finish and returns its `ShellResult`. |
| `stop($gracePeriod)` | Stops the command and returns its `ShellResult`.  The command has 10 seconds to exit on its own by default. |
| `waitUntil($condition, $seconds)` | Waits until the command is ready.  See below. |
| `latestOutput()` | Text written to STDOUT since the last call. |
| `latestErrorOutput()` | Text written to STDERR since the last call. |
| `output()` | All text written to STDOUT so far. |
| `errorOutput()` | All text written to STDERR so far. |
| `pid()` | The process id, or null when the command is not running. |

When you stop a command, `failed()` and `stopped()` are both true for its result.

To run several commands at once, start all of them before you wait:
```php
$processes = array_map(fn($file) => Shell::start(['gzip', $file]), $files);
foreach($processes as $process) $process->wait()->throw();
```

Use `waitUntil()` to continue once a command is ready, such as a server that needs time to start.  Supply a regular expression to find in the output, or a closure that returns true when ready.  It returns false if the time limit is reached or the command finishes first.  The command keeps running when the time limit is reached.
```php
$server = Shell::forever()->start(['npm', 'run', 'dev']);
if(!$server->waitUntil('/ready in/', 30)) {
    Shell::output($server->stop());
    return Command::FAILURE;
}
```

Things to know:
- **The command stops when PHP does.**  It also stops if you do not keep the returned object in a variable.  A command started during a web request ends with that request, so use a [queue](queue) for long tasks.
- Timeouts are only enforced when you call `running()` or `wait()`, so call one of them regularly.  The default timeout of 60 seconds still applies.
- Use an array for commands you plan to stop.  With a string, only the shell is stopped and the programs it started may continue.
- Call `latestOutput()` one more time after the loop, since a command can write more text right before it finishes.

<br>

## 9. Environment Variables <a id="env"></a>
Commands receive variables set by the system.  Values from your `.env` file are **not** shared with commands.  This protects your secrets, and allows PHPUnit to use `.env.testing`.

Use `env()` when a command needs a value:
```php
Shell::env(['MYSQL_PWD' => env('DB_PASSWORD')])
    ->run(['mysqldump', '-u', env('DB_USERNAME'), env('DB_DATABASE')]);
```

Only the names of these variables are logged.

<br>

## 10. Protecting Secrets <a id="redact"></a>
Commands are logged by default.  Use `redact()` when an argument contains a secret:
```php
Shell::redact($token)->run(['curl', '-H', "Authorization: Bearer {$token}", $url]);
```

The value is replaced with `********` in logged commands, `Shell::output()`, and exception messages.  The text returned by `output()` and `errorOutput()` is not changed.

> ⚠️ **Note:** Arguments may be visible to other users on the same machine while a command is running.  Use `env()` or `input()` for secrets when the program supports it.

<br>

## 11. Using a Different Shell <a id="custom-shell"></a>
Use `shell()` to choose the shell that runs the command:
```php
Shell::shell(['bash', '-c'])->run('echo {1..5}');
Shell::shell(['powershell', '-NoProfile', '-Command'])->run('Get-Process');
```

Array commands are escaped for `sh`, `bash`, `dash`, `ksh`, and `zsh`.  Other shells, such as PowerShell, only accept string commands.

<br>

## 12. Scripts <a id="scripts"></a>
Keep scripts for your project in `app/Scripts`.  Create one with the `make:script` command:
```bash
php console make:script backup.sh
```

The new script is ready to run and has a starting line for Bash, PHP (`.php`), or Python (`.py`) based on its extension.  Run it with `script:run`:
```bash
php console script:run backup.sh
```

Use `--category` to organize scripts into sub-directories, and `--param` for each value you want to pass to the script:
```bash
php console make:script convert.sh --category=media
php console script:run convert.sh --category=media --param=input.mp4 --param=output.mov
```

Things to know:
- Scripts are connected to your terminal and do not have a time limit.
- `script:run` returns the exit code of the script.
- Values from your `.env` file are not available to scripts.  See [Environment Variables](#env).
- A script you add yourself must be executable.  Use `chmod +x` to change this.

<br>

## 13. Testing <a id="testing"></a>

### A. Faking Commands <a id="fake"></a>
Use `Shell::fake()` in your tests so that commands are not actually run.  Supply the commands you expect along with a response for each one.

```php
Shell::fake([
    'git status*' => 'nothing to commit',
    'git push' => 1,
    'npm *' => Shell::response(errorOutput: 'Not found', exitCode: 127),
    'ffmpeg *' => Shell::response(timedOut: true),
    'echo *' => fn(ShellCall $call) => $call->rawCommand[1],
]);
```

| Response | Result |
|----------|--------|
| String | Successful command with this output. |
| Integer | Command with this exit code. |
| `Shell::response()` | Full control over `output`, `errorOutput`, `exitCode`, `timedOut`, and `runningChecks`. |
| Closure | Receives a `ShellCall` and returns any of the other types. |

How commands are matched:
- `*` matches any text.  Every other character must match exactly.
- The pattern must match the entire command.
- Arrays are joined with spaces, so `['git', 'push']` is matched as `git push`.
- Commands for `pipe()` are joined with ` | `, such as `mysqldump * | gzip`.
- The first match is used, so place specific patterns before general ones.

A command that does not match any pattern throws an exception.  This prevents a test from running a real command by accident.  Use `'*' => ''` as the last pattern to allow every command.

Commands that use `start()` are finished right away.  Use `runningChecks` to set how many times `running()` returns true first:
```php
Shell::fake(['ffmpeg *' => Shell::response(runningChecks: 3)]);
```

When `saveTo()` is used, the output of a successful response is written to the file.

Prompts are not answered when a command is faked.  The patterns and answers set with `expect()` are available from the `expects` property of `ShellCall`.

Test classes that extend `ApplicationTestCase` stop faking automatically after each test.  If your class extends PHPUnit's `TestCase`, call `Shell::restore()`.  The same applies if you override `tearDown()` without calling `parent::tearDown()`.
```php
protected function tearDown(): void {
    Shell::restore();
    parent::tearDown();
}
```

<br>

### B. Assertions <a id="assertions"></a>

| Function | Description |
|----------|-------------|
| `Shell::assertRan($expected)` | The command was run at least once. |
| `Shell::assertNotRan($expected)` | The command was not run. |
| `Shell::assertRanTimes($expected, $times)` | The command was run this many times. |
| `Shell::assertNothingRan()` | No commands were run. |

Example:
```php
public function test_video_is_converted(): void {
    Shell::fake(['ffmpeg *' => '']);

    (new VideoService())->convert('input.mp4');

    Shell::assertRanTimes('ffmpeg *', 1);
    Shell::assertNotRan('rm *');
}
```

Use a closure to check the options for a command:
```php
use Console\Shell\ShellCall;

Shell::assertRan(fn(ShellCall $call) =>
    $call->matches('ffmpeg *') && $call->path === '/srv/media'
);
```

The `ShellCall` class has the following properties: `command`, `rawCommand`, `display`, `path`, `env`, `input`, `timeout`, `idleTimeout`, `interactive`, `shell`, and `started`.
