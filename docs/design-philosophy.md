# Design Philosophy

MOUJ is built around a simple idea:

> **Keep things simple. Give every layer one clear responsibility. Add complexity only when a real requirement justifies it.**

A framework should make common application work easier without hiding the fundamentals or forcing developers to learn a large collection of abstractions. MOUJ aims to provide useful infrastructure while keeping its internal structure understandable.

This document explains the reasoning behind MOUJ by comparing a small **native PHP** implementation with the corresponding MOUJ approach.

## 1. The guiding principles

| Principle | What it means in MOUJ |
| --- | --- |
| Simplicity | Prefer the smallest solution that clearly solves the problem. |
| Single responsibility | Each class or layer should have one focused job. |
| Separation of concerns | Keep HTTP handling, business logic, persistence, and infrastructure separate. |
| Low coupling | Components should depend on clear contracts and avoid unnecessary knowledge of each other's internals. |
| Maintainability | Code should be easy to read, test, debug, and change. |
| Extensibility | Add capabilities without making existing code unnecessarily complicated. |

**Simple does not mean incomplete.** It means that complexity must earn its place. A new interface, factory, manager, builder, or design pattern should solve an actual problem—not exist only to make the architecture look sophisticated.

## 2. Routing: from conditions to route declarations

### Native PHP

A small application can route requests directly:

```php
<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

header('Content-Type: application/json');

if ($method === 'GET' && $path === '/welcome') {
    echo json_encode(['message' => 'Welcome']);
} elseif ($method === 'GET' && $path === '/users') {
    echo json_encode(['users' => []]);
} else {
    http_response_code(404);
    echo json_encode(['message' => 'Not Found']);
}
```

This is perfectly reasonable for a tiny application. As routes grow, however, the same file can become responsible for URL matching, HTTP methods, response formatting, and application behavior.

### MOUJ

A controller declares the route close to the action that handles it:

```php
use Core\Server\Attributes\Controller;
use Core\Server\Attributes\GET;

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

The framework divides the routing work into focused components:

| Component | Responsibility |
| --- | --- |
| `RouteScanner` | Discovers controller route attributes. |
| `RouteCache` | Stores and reloads the compiled route information. |
| `Router` | Matches the request method and path, resolves the controller, and dispatches the action. |

The developer declares what endpoint exists. MOUJ handles discovering and dispatching it.

## 3. Dependency Injection: explicit construction and automatic resolution

Dependency Injection is a programming technique, not something invented by a framework.

### Native PHP

A service can receive its dependency through its constructor:

```php
class UserService
{
    public function __construct(
        private Logger $logger
    ) {}
}
```

The application must then construct the object graph:

```php
$logger = new Logger();
$userService = new UserService($logger);
```

For a small application, explicit construction is clear and useful. In a larger application, the composition code can become repetitive as dependencies grow.

### MOUJ

MOUJ's container can resolve class-typed constructor dependencies. A service can be registered with `#[Service]`:

```php
use Core\Container\Attributes\Service;

#[Service]
class UserService
{
    public function __construct(
        private Logger $logger
    ) {}
}
```

The container is responsible for constructing objects and resolving their class dependencies.

Current scope matters:

- Constructor injection supports resolvable, non-builtin class types.
- Property injection is available for typed properties marked with `#[DI]`.
- Classes marked with `#[Service]` are cached as singletons within that container.
- Circular dependency resolution is detected.
- Arbitrary scalar values are not currently injected from `.env`.
- Interface-to-implementation binding is not currently provided.

The goal is not to make object creation mysterious. It is to remove repetitive construction work while keeping dependencies visible in the class definition.

## 4. Database access: PDO and the MOUJ data layer

### Native PHP

With PDO, an application can execute a prepared query directly:

```php
$pdo = new PDO(
    'mysql:host=127.0.0.1;dbname=app',
    'username',
    'password'
);

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([1]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);
```

PDO is already a good native PHP tool. The application is responsible for connection setup, query execution, and organizing repeated data-access code.

### MOUJ

MOUJ provides a PDO connection layer and a lightweight ORM/data-access API. For example:

```php
$users = $orm->findAll(User::class);
$user = $orm->findById(User::class, 1);
```

Entities can describe their mapping with PHP attributes:

```php
use Core\Database\Attributes\Entity;
use Core\Database\Attributes\Id;
use Core\Database\Attributes\GeneratedValue;
use Core\Database\Attributes\Column;

#[Entity(table: 'users')]
class User
{
    #[Id]
    #[GeneratedValue]
    #[Column(type: 'INT')]
    private ?int $id = null;

    #[Column(type: 'VARCHAR', length: 150)]
    private string $name;
}
```

The current database components have focused responsibilities:

| Component | Responsibility |
| --- | --- |
| `Connection` | Creates and provides the PDO connection. |
| `EntityDiscovery` | Discovers mapped entity classes. |
| `ReflectionManager` | Reads entity and property metadata. |
| `SchemaGenerator` | Generates schema SQL from entity metadata. |
| `SchemaManager` | Applies the configured schema synchronization strategy. |
| `ITORM` | Provides the current basic data-access operations. |

MOUJ's current ORM is intentionally modest. It is not a full replacement for Doctrine or Hibernate: for example, its basic read methods return array data rather than fully hydrated entity objects, and schema `update` is not a migration system.

## 5. Logging: one API, a focused writer

### Native PHP

For a simple application, a log line can be appended to a file:

```php
file_put_contents(
    'storage/logs/app.log',
    '[INFO] Application started' . PHP_EOL,
    FILE_APPEND
);
```

As the application needs multiple levels and output destinations, logging behavior should be organized rather than copied throughout the codebase.

### MOUJ

The application uses the logger API:

```php
Logger::info('Application started');
Logger::error('Database connection failed');
```

MOUJ separates the public logging API from the writing responsibility:

- `Logger` exposes log levels such as debug, info, warning, and error.
- `LogWriter` handles writing to the configured output, such as the console, a file, or both.

Application code says what should be logged; the logging component handles where and how it is written.

## 6. Bootstrap: one clear startup responsibility

### Native PHP

A small application may load its dependencies and configuration from a front controller:

```php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../routes.php';
```

This is enough for a small project. As startup work grows, it helps to give the CLI entry point, HTTP entry point, and application server distinct responsibilities.

### MOUJ

The repository separates the main entry points:

```text
bin/
├── mouj
├── mouj.php
└── bootstrap.php

public/
└── index.php

core/
└── Server/
    └── Server.php
```

At a high level:

- `bin/mouj` is the executable CLI entry point.
- `bin/mouj.php` handles CLI command execution.
- `bin/bootstrap.php` prepares the application environment for CLI startup.
- `public/index.php` is the HTTP front controller.
- `Server` coordinates HTTP application startup and request handling.

The CLI startup and HTTP request lifecycle are related, but they are not the same entry point. See [Bootstrap Lifecycle](bootstrap.md) for the detailed current flow.

## 7. How the layers fit together

The application-facing flow should remain easy to understand:

```mermaid
flowchart TD
    Request[HTTP Request] --> Router[Router]
    Router --> Controller[Controller]
    Controller --> Service[Service]
    Service --> DataAccess[Data Access]
    DataAccess --> Database[(Database)]

    Container[DI Container] -. creates dependencies .-> Controller
    Container -. creates dependencies .-> Service
    Logger[Logger] -. application infrastructure .-> Service
    Config[Configuration] -. provides settings .-> DataAccess
```

The framework's internal components support this flow:

```mermaid
flowchart LR
    Developer[Developer] --> Application[Application Code]
    Application --> Routing[Routing]
    Application --> DI[Dependency Injection]
    Application --> ORM[Database / ORM]
    Application --> Logging[Logging]
    Application --> Config[Configuration]
    Developer --> CLI[CLI]
```

Not every application needs every layer to be a separate class. The separation should clarify responsibilities, not create ceremony.

## 8. Architectural rules of thumb

When adding or changing a MOUJ component, ask:

1. What concrete problem does this component solve?
2. Does it have one clear responsibility?
3. Is the same job already handled by an existing component?
4. Does the abstraction reduce coupling or repetition enough to justify its cost?
5. Can a developer understand the feature without learning several extra classes?
6. Can it be tested without starting the entire framework?

For example, do not add a `RepositoryFactoryInterface`, `RepositoryBuilder`, and `RepositoryManager` merely to read a row from a table. Start with the simplest clear design. Introduce a repository or another abstraction when the application has a real data-access boundary or complexity that benefits from it.

## 9. The MOUJ promise

MOUJ aims to offer the convenience of a framework without losing the clarity of native PHP:

- Developers should understand the PHP concepts behind each feature.
- Framework components should have focused responsibilities.
- Application code should stay readable and explicit.
- Abstractions should solve real problems.
- The framework should grow deliberately, not through complexity for its own sake.

**MOUJ is not about writing more architecture. It is about making everyday application development simpler while keeping the architecture understandable.**
