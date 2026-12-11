# MOUJ Logging

MOUJ provides a central logger in `Core\\Logging\\Logger`. It can write messages to the terminal, a log file, or both destinations.

## Log levels

The current logger supports these levels, from least severe to most severe:

| Level | Purpose |
| --- | --- |
| `DEBUG` | Detailed diagnostic information, such as route registration and route matching. |
| `INFO` | Normal lifecycle events, HTTP request summaries, and successful database-query summaries. |
| `WARNING` | Recoverable or unexpected situations, such as a route that was not found. |
| `ERROR` | Failed operations, exceptions, and request/database errors. |
| `SQL` | SQL statements emitted by the database SQL logger when SQL logging is enabled. |

The configured threshold controls which regular levels are emitted. For example, `INFO` allows INFO, WARNING, and ERROR messages while suppressing DEBUG messages. `DEBUG` allows all four regular levels.

SQL statements are emitted only when `MOUJ_ORM_SHOW_SQL=true`. They are also gated by the logger's DEBUG threshold.

## Output destinations

Set `MOUJ_LOG_OUTPUT` to one of the following:

| Value | Behavior |
| --- | --- |
| `console` | Write logs to the terminal's standard error stream (STDERR). |
| `file` | Append logs to the configured log file. |
| `both` | Write each log entry to both STDERR and the log file. |

The default log path is `storage/logs/mouj.log`. Relative paths are resolved from the framework/application root. MOUJ creates the parent directory when file output is enabled.

## Environment configuration

Example:

```dotenv
MOUJ_LOG_LEVEL=DEBUG
MOUJ_LOG_OUTPUT=both
MOUJ_LOG_PATH=storage/logs/mouj.log
```

Supported levels are `DEBUG`, `INFO`, `WARNING`, and `ERROR`. An invalid level falls back to `DEBUG`. An invalid output destination falls back to `console`.

The current logger also accepts the legacy `ASTRIX_LOG_LEVEL`, `ASTRIX_LOG_OUTPUT`, and `ASTRIX_LOG_PATH` keys as fallbacks. Prefer the `MOUJ_*` names in new configuration.

## Log format

A regular entry has this general format:

```text
[MOUJ::2026-12-11 20:30:00] [INFO] [MOUJ SERVER] HTTP Request | {"method":"GET","uri":"/welcome","status":200,"duration_ms":1.25}
```

The context array is appended as JSON. Terminal colors are enabled when the output stream supports them. You can force colors with `FORCE_COLOR=1` or disable them with `NO_COLOR`.

SQL entries use the `[SQL]` level and include the SQL statement on the following line.

## Using the logger

```php
use Core\\Logging\\Logger;

Logger::debug('Controller discovered', ['controller' => 'HomeController']);
Logger::info('User signed in', ['user_id' => 42]);
Logger::warning('Route not found', ['uri' => '/missing']);
Logger::error('Payment failed', ['order_id' => 15]);

// General module-specific log:
Logger::log('INFO', 'APP SERVICE', 'Operation completed', [
    'duration_ms' => 12.4
]);
```

The logger initializes itself on first use and loads the application's `.env` configuration. The convenience methods `debug()`, `info()`, `warning()`, and `error()` use the `MOUJ SERVER` module label. Use `log()` when a custom module label is needed.

## Database query logging

The database SQL logger uses:

```dotenv
MOUJ_ORM_SHOW_SQL=true
MOUJ_ORM_FORMAT_SQL=true
```

- `MOUJ_ORM_SHOW_SQL=true` prints SQL statements through the configured logger destinations.
- `MOUJ_ORM_FORMAT_SQL=true` adds line breaks before recognized SQL keywords to make statements easier to read.
- Successful query execution is logged at INFO with duration and affected-row count.
- Failed queries are logged at ERROR with duration and exception details, then the exception is rethrown.

Avoid verbose SQL and debug logging in production if statements or context could reveal sensitive information.
