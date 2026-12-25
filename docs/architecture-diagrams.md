# MOUJ Framework — Architecture Diagrams

This page explains the current MOUJ implementation visually. It is a companion to the [design philosophy](design-philosophy.md), [bootstrap lifecycle](bootstrap.md), [routing](routing.md), [application architecture](architecture.md), and [ORM](orm.md) guides.

> **Architecture rule:** keep each layer focused. MOUJ should remove repetitive infrastructure work, not hide PHP or introduce abstractions without a practical reason.

## 1. The big picture

A MOUJ project contains application code and framework infrastructure. The application owns its controllers, services, and models. MOUJ provides the mechanisms that connect them.

```mermaid
flowchart TB
    DEV["Developer"]
    subgraph APP["MOUJ Application"]
        CTRL["Controllers\nHTTP entry actions"]
        SVC["Services\nApplication / business logic"]
        MODEL["Models / Entities\nApplication data mapping"]
    end
    subgraph FW["MOUJ Framework"]
        ROUTER["Routing\nmatch and dispatch"]
        CONTAINER["DI Container\nconstruct dependencies"]
        ORM["Database / ITORM\nPDO and data operations"]
        CONFIG["Configuration\n.env settings"]
        LOG["Logging\nLogger and LogWriter"]
        CLI["CLI\ncreate and run projects"]
    end
    DB[("MySQL / MariaDB")]
    DEV --> CLI
    DEV --> APP
    CTRL --> ROUTER
    ROUTER --> CONTAINER
    CONTAINER --> CTRL
    CTRL --> SVC
    SVC --> ORM
    ORM --> MODEL
    ORM --> DB
    CONFIG -. configuration .-> ORM
    CONFIG -. configuration .-> LOG
    APP -. diagnostics .-> LOG
```

**How to read it:** a request enters through routing, the container supplies the controller and its dependencies, application code performs its work, and the data layer communicates with the database. Logging and configuration support the application without owning its business rules.

## 2. HTTP request lifecycle

The CLI bootstrap and the HTTP request entry point are separate stages. The CLI prepares the application once before starting PHP's built-in development server. The public entry point then handles incoming requests.

```mermaid
flowchart TD
    A["Developer runs: mouj run dev"] --> B["bin/mouj"]
    B --> C["bin/mouj.php"]
    C --> D["bin/bootstrap.php"]
    D --> E["Composer autoload + .env"]
    E --> F["Load / compile route cache"]
    F --> G["Discover entities and sync schema\nwhen ORM mode is enabled"]
    G --> H{"Bootstrap successful?"}
    H -- No --> X["Write error to STDERR\nStop startup"]
    H -- Yes --> I["Start PHP built-in server"]
    I --> J["Incoming HTTP request"]
    J --> K["public/index.php"]
    K --> L["Create Server and call run()"]
    L --> M["Discover #[Service] classes"]
    M --> N["Load / compile routes"]
    N --> O["Router dispatch"]
    O --> P["Match method + path"]
    P --> Q["Resolve controller via Container"]
    Q --> R["Invoke controller action"]
    R --> S["Format response"]
    S --> T["HTTP response"]
```

**Important distinction:** route information is loaded or compiled during CLI bootstrap and is also loaded or compiled by the server request setup. The diagram intentionally shows both stages; it does not imply that the CLI passes a live PHP route array into every request.

## 3. Routing responsibilities

The developer declares endpoints with PHP Attributes. MOUJ's routing components discover, cache, match, and dispatch those declarations.

```mermaid
flowchart LR
    A["Controller methods\n#[GET] #[POST] #[PUT] #[DELETE]"] --> B["RouteScanner\nfind route attributes"]
    B --> C["Route definitions"]
    C --> D["RouteCache\nload or compile JSON cache"]
    D --> E["Router\nmatch HTTP method + path"]
    E --> F["Container\nresolve controller"]
    F --> G["Controller action"]
    G --> H["Response"]
```

Example:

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

| Component | One responsibility |
| --- | --- |
| `RouteScanner` | Find controller methods and their route attributes. |
| `RouteCache` | Save and reload compiled route definitions. |
| `Router` | Match the current request and invoke the selected action. |

## 4. Dependency Injection

Dependency Injection is possible in plain PHP. MOUJ's container automates the repetitive construction of class dependencies.

```mermaid
flowchart TD
    A["Router needs a Controller"] --> B["Container.get(Controller)"]
    B --> C["Reflect on constructor / properties"]
    C --> D{"Has class dependency?"}
    D -- Yes --> E["Resolve dependency recursively"]
    E --> C
    D -- No --> F["Instantiate object"]
    F --> G["Inject #[DI] properties"]
    G --> H["Return ready object"]
```

A simple constructor-injection example:

```php
#[Service]
class UserService
{
    public function __construct(
        private Logger $logger
    ) {}
}
```

The class still declares what it needs. The container takes responsibility for creating and connecting those objects. In the current implementation, marked services are cached within the container; this is not a promise of one global instance across all HTTP requests.

## 5. Database and ORM flow

The ORM layer maps entity metadata and provides basic data operations. It uses PDO underneath; it is not intended to pretend that SQL or the database do not exist.

```mermaid
flowchart TD
    A["Application Service"] --> B["ITORM"]
    B --> C["Connection"]
    C --> D["PDO"]
    D --> E[("MySQL / MariaDB")]
    F["Entity classes + PHP Attributes"] --> G["EntityDiscovery"]
    G --> H["ReflectionManager"]
    H --> I["SchemaGenerator"]
    I --> J["SchemaManager"]
    J --> E
    K[".env / Config"] -. database settings .-> C
    K -. DDL mode .-> J
```

| Component | One responsibility |
| --- | --- |
| `Connection` | Create and provide the PDO connection. |
| `EntityDiscovery` | Find mapped entity classes. |
| `ReflectionManager` | Read entity and property metadata. |
| `SchemaGenerator` | Generate schema SQL from metadata. |
| `SchemaManager` | Apply the selected schema synchronization mode. |
| `ITORM` | Provide the current basic CRUD/data-access operations. |

The current `update` schema mode is limited synchronization, not a full migration system. The `create` mode can drop and recreate mapped tables, so it can destroy data.

## 6. Logging: a small public API, a focused writer

```mermaid
flowchart LR
    A["Application code"] --> B["Logger\ninfo / warning / error / debug"]
    B --> C["LogWriter"]
    C --> D["Console"]
    C --> E["Log file"]
```

Application code uses `Logger`. The writing mechanism is delegated to `LogWriter`. This keeps the public logging API separate from output details.

## 7. Native PHP versus MOUJ

The point is not that native PHP is wrong. Native PHP is the foundation. MOUJ packages repeated infrastructure tasks so application code can stay focused.

```mermaid
flowchart TB
    subgraph NATIVE["Native PHP approach"]
        N1["Read request globals"] --> N2["if / elseif route matching"]
        N2 --> N3["new Controller()"]
        N3 --> N4["Manually create dependencies"]
        N4 --> N5["Write PDO queries"]
        N5 --> N6["Format and send response"]
    end
    subgraph MOUJ["MOUJ approach"]
        M1["Declare route with Attribute"] --> M2["Router + RouteScanner"]
        M2 --> M3["Container resolves Controller"]
        M3 --> M4["Controller calls Service"]
        M4 --> M5["ITORM / PDO"]
        M5 --> M6["MOUJ formats response"]
    end
```

Both approaches can build an application. MOUJ's value is organizing recurring work into focused components while keeping the underlying PHP concepts visible.

## 8. The responsibility test

Before adding a class, interface, manager, factory, or design pattern, ask:

1. What concrete problem does it solve?
2. Which single responsibility does it own?
3. Does it reduce coupling or repetition enough to justify itself?
4. Would a simpler class or function solve the same problem clearly?

If a new abstraction does not provide a practical benefit, do not add it just to make the architecture look more complex.

---

**MOUJ in one sentence:** Native PHP remains the foundation; MOUJ organizes common framework responsibilities into small, understandable layers.
