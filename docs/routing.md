# Routing and Controllers

MOUJ uses PHP attributes to declare routes on controller methods. At request time, the server scans the `app/Controllers` directory, finds classes marked with `#[Controller]`, and registers the route attributes on their public, non-static methods.

## A basic controller

```php
<?php

namespace App\\Controllers;

use Core\\Server\\Attributes\\Controller;
use Core\\Server\\Attributes\\GET;

#[Controller]
class WelcomeController
{
    #[GET('/welcome')]
    public function index(): array
    {
        return [
            'message' => 'Welcome to MOUJ Framework'
        ];
    }
}
```

Open `GET /welcome` to call the `index()` action.

## Supported HTTP method attributes

MOUJ currently provides these route attributes:

| Attribute | HTTP method | Typical use |
| --- | --- | --- |
| `#[GET('/path')]` | GET | Read or retrieve a resource |
| `#[POST('/path')]` | POST | Submit data or create a resource |
| `#[PUT('/path')]` | PUT | Replace/update a resource |
| `#[DELETE('/path')]` | DELETE | Delete a resource |

Example:

```php
use Core\\Server\\Attributes\\Controller;
use Core\\Server\\Attributes\\GET;
use Core\\Server\\Attributes\\POST;
use Core\\Server\\Attributes\\PUT;
use Core\\Server\\Attributes\\DELETE;

#[Controller]
class ProductController
{
    #[GET('/products')]
    public function index(): array
    {
        return ['action' => 'list'];
    }

    #[POST('/products')]
    public function store(): array
    {
        return ['action' => 'create'];
    }

    #[PUT('/products/{id}')]
    public function update(int $id): array
    {
        return ['action' => 'update', 'id' => $id];
    }

    #[DELETE('/products/{id}')]
    public function destroy(int $id): array
    {
        return ['action' => 'delete', 'id' => $id];
    }
}
```

## PUT versus update

`PUT` is an HTTP request method. `update` is simply a common name for the controller action or application operation.

For example, `#[PUT('/products/{id})]` declares that the route accepts an HTTP PUT request. The method can be named `update()`, but MOUJ does not require that name.

MOUJ currently has no `PATCH` route attribute. Do not document PATCH as supported until it is implemented.

## Route parameters

A path segment surrounded by braces is treated as a parameter:

```php
#[GET('/users/{id}')]
public function show(int $id): array
{
    return ['user_id' => $id];
}
```

The router captures the matching segment and passes it to the controller action as a positional argument. Route parameters are currently matched as path strings; validate and cast input in your application before using it.

## Responses

- If a controller action returns an array or object, the router sends JSON with the `application/json` content type.
- For scalar values, it sends a plain-text response.
- An unmatched route returns HTTP 404.
- An exception during request execution returns HTTP 500 and is logged.

## Discovery rules

- Controller classes must have `#[Controller]`.
- Controller files are scanned recursively under `app/Controllers`.
- Only public, non-static methods are considered for route registration.
- Route attributes are attached to methods.
- The current router matches the HTTP method and URL path. Query strings are excluded from path matching.

The current router is intentionally small and is still evolving; middleware, PATCH, named route generation, and advanced request/response objects are not documented as available features.
