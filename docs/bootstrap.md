# Bootstrap and Request Lifecycle

This document describes the startup flow implemented in the current MOUJ source. It distinguishes the one-time CLI bootstrap from the PHP development server's per-request entry point.

## 1. Start the development server

From the root directory of a generated MOUJ application:

```bash
mouj run dev
```

The CLI checks that the current directory looks like a MOUJ project, validates the requested environment and port, then executes `bin/bootstrap.php`. The HTTP server is started only if that bootstrap script exits successfully.

The current development server is PHP's built-in server. MOUJ does not currently start an embedded Tomcat-style application server.

## 2. One-time application bootstrap

The CLI runs `bin/bootstrap.php` before starting the development server. Its current responsibilities are:

1. Load Composer's autoloader.
2. Load the application's `.env` file through `Core\\Database\\Config`.
3. Load or compile the route cache from `app/Controllers` using `RouteScanner`.
4. Read `MOUJ_ORM_DDL_AUTO` (with the legacy `ASTRIX_ORM_DDL_AUTO` fallback).
5. If schema synchronization is enabled, discover entities under `app/Models` and run the configured schema synchronization.

If ORM mode is `none`, bootstrap skips entity discovery and database synchronization. If the models directory does not exist, it also skips ORM synchronization.

A bootstrap exception is written to STDERR and the script exits with a non-zero status. The CLI then stops and does not start the HTTP server.

## 3. HTTP entry point

After bootstrap succeeds, the CLI starts PHP's built-in development server with:

```bash
php -S 127.0.0.1:8080 -t public public/index.php
```

The exact host and port can be changed with `--host` and `--port`.

For each incoming request, `public/index.php`:

1. Loads Composer's autoloader.
2. Creates `Core\\Server\\Server`.
3. Calls `Server::run()`.

## 4. Server and request handling

The current `Server` constructor:

- Initializes the logger.
- Creates a dependency-injection `Container`.
- Creates a `Router` using that container.

For each request, `Server::run()`:

1. Discovers services marked with `#[Service]` under `app/Services`.
2. Loads or compiles the route cache for controllers under `app/Controllers`.
3. Passes the compiled routes to the router.
4. Dispatches the current HTTP request.

The router matches the HTTP method and URL path, resolves the controller through the container, invokes the route action, and formats the returned value as JSON for arrays/objects or plain text for scalar values.

## 5. Error behavior

- A failure in `bin/bootstrap.php` stops server startup.
- A route that does not match returns HTTP 404.
- An exception during request dispatch is logged and returns HTTP 500.
- An exception escaping the server's request setup is logged and returns a generic HTTP 500 response.

## 6. Current boundaries

The lifecycle above reflects the current implementation, not a promise that every planned framework feature already exists.

MOUJ does not currently expose a public application-kernel API, lifecycle event hooks, middleware pipeline, or configurable server-driver abstraction. The development command uses PHP's built-in server. These may be considered in future architecture work, but should not be assumed to exist today.
