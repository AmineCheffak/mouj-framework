# MOUJ Framework

**Ride the Wave of Development.**

MOUJ is an experimental PHP framework project (v1.0.0) featuring an attribute-based HTTP router, a reflection-based dependency injection container, a PDO database layer, an ORM schema synchronizer, a CLI, and configurable logging.

> MOUJ is under active development. The current CLI commands and capabilities documented here describe the code in this repository.

## How MOUJ works

MOUJ follows one central rule:

> **Keep things simple. Give every layer one clear responsibility. Add complexity only when a real requirement justifies it.**

MOUJ is built on native PHP features. It organizes recurring application infrastructure—routing, dependency construction, database access, configuration, and logging—so developers can focus on their application code. It does not aim to hide PHP or introduce abstractions just for the sake of complexity.

### 1. Framework architecture

The application contains the controllers, services, and models. MOUJ provides the infrastructure that connects those parts.

```mermaid
flowchart TB
    DEV["Developer"] --> CLI["MOUJ CLI"]
    DEV --> APP

    subgraph APP["Your MOUJ application"]
        CTRL["Controllers\nHandle HTTP actions"]
        SVC["Services\nApplication and business logic"]
        MODEL["Models / Entities\nDescribe application data"]
        CTRL --> SVC
    end

    subgraph CORE["MOUJ framework"]
        ROUTER["Router\nMatch and dispatch routes"]
        CONTAINER["DI Container\nCreate objects and resolve dependencies"]
        ORM["ITORM / Database layer\nData access through PDO"]
        CONFIG["Configuration"]
        LOGGER["Logger / LogWriter"]
    end

    ROUTER --> CONTAINER
    CONTAINER -. creates .-> CTRL
    SVC --> ORM
    ORM --> MODEL
    ORM --> DB[("MySQL / MariaDB")]
    CONFIG -. settings .-> ORM
    APP -. logs .-> LOGGER
```

**Request flow in simple words:**

1. A request reaches the framework's Router.
2. The Router finds the matching route and asks the DI Container for its controller.
3. The Container creates the controller and resolves its class dependencies.
4. The controller calls a Service when application logic is needed.
5. The Service uses the data layer when it needs to read or write data.
6. MOUJ turns the action result into an HTTP response.

### 2. What each layer is responsible for

| Layer / component | Main responsibility | What it should not own |
| --- | --- | --- |
| CLI | Create projects and run framework commands | Application business rules |
| Router | Match HTTP method and path, then dispatch | Database queries |
| RouteScanner | Discover controller route attributes | Execute controller business logic |
| RouteCache | Store and reload compiled route definitions | Decide application behavior |
| DI Container | Construct objects and resolve dependencies | Implement business rules |
| Controller | Receive an endpoint call and shape its result | Own complex business logic or low-level SQL |
| Service | Coordinate application and business logic | Handle route discovery |
| ITORM / Database | Perform the current data-access operations | Decide HTTP routing |
| Logger / LogWriter | Record diagnostic messages to configured outputs | Control application flow |
| Config | Read framework environment configuration | Own the behavior of every module |

This separation keeps changes local: changing how routes are cached should not require rewriting business services, and changing business rules should not require changing the Router.

### 3. From command to HTTP response

The development lifecycle has two distinct parts: the CLI prepares the application, then PHP's built-in server handles HTTP requests through the public entry point.

```mermaid
flowchart TD
    A["mouj run dev"] --> B["CLI: bin/mouj.php"]
    B --> C["bin/bootstrap.php"]
    C --> D["Load Composer autoloader and .env"]
    D --> E["Load / compile route cache"]
    E --> F["Run ORM schema synchronization\nif enabled"]
    F --> G{"Bootstrap successful?"}
    G -- No --> H["Report error and stop"]
    G -- Yes --> I["Start PHP built-in server"]
    I --> J["HTTP request"]
    J --> K["public/index.php"]
    K --> L["Server::run()"]
    L --> M["Discover services and load routes"]
    M --> N["Router dispatches request"]
    N --> O["Controller → Service → Data layer"]
    O --> P["HTTP response"]
```

The CLI bootstrap and request setup are separate stages in the current implementation. In particular, the server request setup loads or compiles route information too; the diagram does not imply that the CLI passes a live route array into each request.

### 4. Routing and dependency resolution

A developer declares a route with a PHP Attribute. MOUJ discovers that declaration, caches route metadata, matches the request, and resolves the controller.

```mermaid
flowchart LR
    A["Controller method\n#[GET('/welcome')]"] --> B["RouteScanner"]
    B --> C["RouteCache"]
    C --> D["Router\nmethod + path match"]
    D --> E["DI Container"]
    E --> F["Controller action"]
    F --> G["Response"]
```

For example:

```php
#[Controller]
class WelcomeController
{
    #[GET('/welcome')]
    public function index(): array
    {
        return ['message' => 'Welcome to MOUJ'];
    }
}
```

The controller declares what the endpoint does. The routing components handle discovering and dispatching it. The Container resolves the controller's class dependencies; the controller does not need to manually construct every dependency.

### 5. Native PHP is the foundation

Native PHP can do all the underlying work. In a small application, explicit routing and object construction may be enough. As an application grows, repeating that infrastructure in every project becomes harder to maintain.

```mermaid
flowchart TB
    subgraph PHP["Native PHP"]
        A["Read request globals"] --> B["Write route conditions"]
        B --> C["Instantiate controller"]
        C --> D["Construct dependencies manually"]
        D --> E["Write PDO queries"]
        E --> F["Build HTTP response"]
    end
    subgraph M["With MOUJ"]
        G["Declare route with Attribute"] --> H["Router discovers and dispatches"]
        H --> I["Container resolves dependencies"]
        I --> J["Controller calls Service"]
        J --> K["ITORM / PDO"]
        K --> L["MOUJ sends response"]
    end
```

MOUJ does not replace native PHP concepts. It gives common responsibilities a clear home, so developers can reuse them instead of rebuilding the same infrastructure for every application.

### 6. The design decision rule

Before adding a new class, interface, manager, factory, or design pattern, ask:

- What real problem does it solve?
- What single responsibility does it own?
- Does it reduce coupling or repeated code?
- Would a simpler function or class be clearer?

If an abstraction does not provide a practical benefit, it does not need to be added. **Simple does not mean incomplete; it means complexity must have a reason.**

For the detailed module diagrams and implementation notes, see [Architecture Diagrams](docs/architecture-diagrams.md) and [Design Philosophy](docs/design-philosophy.md).

## Requirements

- PHP 8.2 or later
- Composer
- MySQL or MariaDB
- PHP PDO MySQL extension

## Install with Composer

The package is available on Packagist. The current published branch is `dev-main`, so install the current development build with:

```bash
composer global require mouj/framework:dev-main
```

Make sure Composer's global binary directory is in your `PATH`. You can check it with:

```bash
composer global config bin-dir --absolute
```

Then create and run an application:

```bash
mouj new my-app
cd my-app
mouj run dev
```

> The command above explicitly installs the current development branch. When a stable release is published and imported by Packagist, use a stable version constraint instead.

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

- [Design Philosophy](docs/design-philosophy.md) — MOUJ's simplicity-first principles, layer responsibilities, and native PHP vs. MOUJ examples.
- [Architecture Diagrams](docs/architecture-diagrams.md) — visual maps of the framework layers, HTTP lifecycle, routing, DI, ORM, logging, and native PHP vs. MOUJ.
- [Bootstrap lifecycle](docs/bootstrap.md) — how the CLI prepares an application, compiles routes, synchronizes ORM schemas, and starts HTTP request handling.
- [Logging](docs/logging.md) — log levels, terminal/file output, and configuration.
- [Routing and Controllers](docs/routing.md) — controller discovery, route attributes, HTTP methods, and route parameters.
- [Dependency Injection and Application Architecture](docs/architecture.md) — controllers, services, DI, and the current repository-layer status.
- [Database and ORM](docs/orm.md) — database configuration, entities, schema modes, and CRUD methods.
- [Composer Installation](docs/installation.md) — global installation, PATH setup, CLI verification, dev versions, stable releases, and troubleshooting.

## Important notes

- The ORM schema mode `create` drops and recreates each mapped table. It can delete existing data. Use it only when that is intended.
- The `update` mode creates missing tables and adds missing non-auto-increment columns. It is not a full database migration system.
- The current HTTP router implements GET, POST, PUT, and DELETE route attributes. PATCH is not implemented.
- New projects generated by the CLI use `MOUJ_*` environment keys. Legacy `ASTRIX_*` keys remain supported for existing projects.
- Do not commit real `.env` files, database credentials, generated logs, or the `vendor/` directory.

## Project status

MOUJ is a learning and development project. APIs and CLI behavior may change while the framework evolves. Check the source code and the documentation before relying on a feature in production.
