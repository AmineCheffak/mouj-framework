# Application Architecture and Dependency Injection

A MOUJ application can separate HTTP handling from business logic and data access:

- **Controller:** receives the HTTP request through a route action and returns a response value.
- **Service:** contains application/business logic and coordinates work.
- **Repository:** an application-level abstraction for data access. A dedicated repository base class or repository auto-discovery system is not currently included in this repository.
- **DI Container:** creates objects and resolves their class-typed dependencies.

## Controller

A controller must use `#[Controller]` so the route scanner can discover it.

```php
namespace App\\Controllers;

use App\\Services\\WelcomeService;
use Core\\Container\\Attributes\\DI;
use Core\\Server\\Attributes\\Controller;
use Core\\Server\\Attributes\\GET;

#[Controller]
class WelcomeController
{
    #[DI]
    private WelcomeService $welcomeService;

    #[GET('/welcome')]
    public function index(): array
    {
        return $this->welcomeService->getMessage();
    }
}
```

The route scanner registers the route. The router asks the DI container for the controller instance before invoking the action.

## Service

A service is a class marked with `#[Service]`. The container scans `app/Services` and registers classes with this attribute.

```php
namespace App\\Services;

use Core\\Container\\Attributes\\Service;

#[Service]
class WelcomeService
{
    public function getMessage(): array
    {
        return ['message' => 'Welcome to MOUJ'];
    }
}
```

Registered services are treated as singletons by the current container: after the first successful resolution, the same instance is reused by that container.

## Dependency injection

MOUJ currently supports two forms of class dependency injection.

### 1. Constructor injection

The container inspects constructor parameters. If a parameter has a non-builtin class type, the container recursively resolves that class.

```php
class OrderService
{
    public function __construct(
        private PaymentService $paymentService
    ) {}
}
```

### 2. Property injection with #[DI]

A typed, non-static property marked with `#[DI]` is injected if it has not already been initialized.

```php
class OrderController
{
    #[DI]
    private OrderService $orderService;
}
```

The property type must be a class type. Built-in types such as `string` and `int`, static properties, and untyped properties are rejected.

### Service lifecycle

- Classes marked with `#[Service]` are registered during service discovery and cached as singletons within the container.
- Other concrete classes can still be resolved with `Container::get()`, but are not cached as singletons by the current implementation.
- The container detects circular dependency resolution and throws an exception.
- Constructor parameters with built-in types can only be supplied when they have default values; the container does not currently read arbitrary scalar values from `.env`.

## Repository layer: current status

The repository pattern is a useful way to keep SQL/data-access code separate from business logic. However, **this version of MOUJ does not include a dedicated Repository attribute, repository scanner, or built-in repository base class**.

The current database base class is `Core\\Database\\ITORM`. It provides basic table operations. An application can wrap those operations in its own repository class and inject that repository into a service. For example, an application-specific repository can be marked with `#[Service]` if it should be a singleton.

Keep in mind that `ITORM` is currently a basic Active Record-style data-access base, not a full repository implementation.

## Suggested responsibility split

1. Controller: route parameters, request validation, and response shaping.
2. Service: business rules and orchestration.
3. Repository/data-access class: database queries and persistence.
4. DI container: object construction and dependency resolution.

This is an architectural recommendation for application code; it should not be confused with built-in framework features that are not yet implemented.
