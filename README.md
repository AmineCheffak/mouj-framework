# MOUJ Framework

**Ride the Wave of Development.**

MOUJ is an experimental PHP framework project (v1.0.0) featuring an attribute-based HTTP router, a reflection-based dependency injection container, a PDO database layer, an ORM schema synchronizer, a CLI, and configurable logging.

> MOUJ is under active development. The Composer package installation workflow is not published yet. The current CLI commands and capabilities documented here describe the code in this repository.

## Requirements

- PHP 8.2 or later
- Composer
- MySQL or MariaDB
- PHP PDO MySQL extension

## Get the source and run locally

Clone the repository and install Composer's autoloader:

```bash
git clone https://github.com/AmineCheffak/mouj-framework.git
cd mouj-framework
composer dump-autoload
```

The CLI can display its available commands:

```bash
php bin/mouj.php help
```

The current CLI command to create an application is:

```bash
php bin/mouj.php new my-app
cd my-app
```

### Environment configuration

The `.env` file is required when the application needs database and other environment configuration. The repository includes `.env.example` as a safe template, not as a replacement for the real runtime file.

For a new application, copy the template and edit the database credentials:

```bash
cp .env.example .env
```

Set `MOUJ_DB_DATABASE`, `MOUJ_DB_USERNAME`, and `MOUJ_DB_PASSWORD` to match your local MySQL/MariaDB setup. Keep the real `.env` file private: it is ignored by Git and must never contain credentials committed to the repository.

Then run:

```bash
mouj run dev
```

The `mouj` command must be available in your PATH. If you are testing directly from the framework source, you can also run the CLI with PHP from the project directory.

## Current CLI commands

| Command | Description |
| --- | --- |
| `mouj new <name>` | Create a new project |
| `mouj run dev` | Bootstrap the app and start the PHP development server |
| `mouj run dev --port=9000` | Start on a custom port |
| `mouj run dev --host=0.0.0.0` | Bind to a custom host |
| `mouj install vendor/package` | Run Composer require inside a MOUJ project |
| `mouj remove vendor/package` | Run Composer remove inside a MOUJ project |
| `mouj --version` | Display the framework version |
| `mouj help` | Display help |

## Documentation

- [Logging](docs/logging.md) — log levels, terminal/file output, and configuration.
- [Routing and Controllers](docs/routing.md) — controller discovery, route attributes, HTTP methods, and route parameters.
- [Dependency Injection and Application Architecture](docs/architecture.md) — controllers, services, DI, and the current repository-layer status.
- [Database and ORM](docs/orm.md) — database configuration, entities, schema modes, and CRUD methods.

## Important notes

- The ORM schema mode `create` drops and recreates each mapped table. It can delete existing data. Use it only when that is intended.
- The `update` mode creates missing tables and adds missing non-auto-increment columns. It is not a full database migration system.
- The current HTTP router implements GET, POST, PUT, and DELETE route attributes. PATCH is not implemented.
- The current project generator writes legacy `ASTRIX_*` environment keys for compatibility. The framework reads `MOUJ_*` keys first and falls back to those legacy keys.
- Do not commit real `.env` files, database credentials, generated logs, or the `vendor/` directory.

## Project status

MOUJ is a learning and development project. APIs and CLI behavior may change while the framework evolves. Check the source code and the documentation before relying on a feature in production.
