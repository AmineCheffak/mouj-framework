# Database and MOUJ ORM

MOUJ currently uses PDO with the MySQL driver and provides a small Active Record-style base class (`Core\\Database\\ITORM`) plus an attribute-based schema synchronizer.

## Database configuration

Configure the database in the application `.env` file:

```dotenv
MOUJ_DB_CONNECTION=mysql
MOUJ_DB_HOST=127.0.0.1
MOUJ_DB_PORT=3306
MOUJ_DB_DATABASE=my_database
MOUJ_DB_USERNAME=my_user
MOUJ_DB_PASSWORD=change-me
MOUJ_DB_CHARSET=utf8mb4
```

The current connection implementation supports the `mysql` driver. It uses PDO exception mode, associative fetch mode, and native prepared statements.

The framework currently supports legacy `ASTRIX_DB_*` keys as fallbacks. Prefer `MOUJ_DB_*` for new applications.

## Entity mapping

A model is discovered for schema synchronization when it is a concrete class under `app/Models` and has the `#[Entity]` class attribute.

```php
<?php

namespace App\\Models;

use Core\\Database\\ITORM;
use Core\\Database\\Attributes\\Entity;
use Core\\Database\\Attributes\\Id;
use Core\\Database\\Attributes\\GeneratedValue;
use Core\\Database\\Attributes\\Column;

#[Entity(table: 'products')]
class Product extends ITORM
{
    protected string $table = 'products';

    #[Id]
    #[GeneratedValue]
    #[Column(type: 'INT')]
    private ?int $id = null;

    #[Column(type: 'VARCHAR', length: 150)]
    private string $name;

    #[Column(type: 'DOUBLE')]
    private float $price;
}
```

Current mapping attributes:

- `#[Entity(table: '...')]` maps a class to a table. If no table name is provided, the lowercased class short name is used.
- `#[Id]` marks the primary key. Exactly one ID property is required per entity.
- `#[GeneratedValue]` marks a generated/auto-increment column.
- `#[Column(type: ..., length: ..., nullable: ..., unique: ...)]` configures the SQL column type and selected column options.

The current reflection mapper recognizes PHP `int`, `float`, `bool`, and `string` property types. Supported SQL type generation includes INT, DOUBLE, BOOLEAN, VARCHAR (with a length), and explicitly specified types such as TEXT.

## Schema synchronization modes

Set `MOUJ_ORM_DDL_AUTO`:

| Mode | Behavior | Caution |
| --- | --- | --- |
| `none` | Disable schema synchronization. | No tables or columns are checked or created. |
| `create` | Drop each mapped table if it exists, then recreate it from the entity metadata. | **Destructive:** existing table data is deleted. |
| `update` | Create a missing table; for an existing table, add missing non-auto-increment columns. | Does not alter existing columns or provide a full migration system. Adding a missing auto-increment column to an existing table throws an exception. |
| `validate` | Verify that each mapped table and its mapped columns exist. | Reports missing tables/columns; it does not repair them. |

Example:

```dotenv
MOUJ_ORM_DDL_AUTO=update
MOUJ_ORM_SHOW_SQL=true
MOUJ_ORM_FORMAT_SQL=true
```

The current project generator creates a legacy `ASTRIX_ORM_DDL_AUTO` key in its starter `.env`; the ORM reads `MOUJ_ORM_DDL_AUTO` first and then falls back to the legacy key.

## When synchronization runs

The CLI's `mouj run dev` command runs `bin/bootstrap.php` before starting the PHP development server. The bootstrap loads the environment, discovers entities in `app/Models`, and synchronizes their schemas according to the selected mode. This is a startup operation, not an operation performed for every HTTP request.

If the ORM mode is enabled, configure a working database connection and make sure the entity directory exists before starting the server.

## Current ITORM operations

Classes extending `ITORM` can use these methods:

| Method | Purpose |
| --- | --- |
| `findAll()` | Retrieve all rows from the model's table. |
| `findById(int $id)` | Retrieve one row by its `id`. |
| `create(array $data)` | Insert a row and return the generated ID. |
| `updateById(int $id, array $data)` | Update columns for the row with the given ID. |
| `deleteById(int $id)` | Delete the row with the given ID. |
| `existsById(int $id)` | Check whether a row with the given ID exists. |

Example:

```php
$productId = $productModel->create([
    'name' => 'Keyboard',
    'price' => 299.00
]);

$product = $productModel->findById($productId);

$productModel->updateById($productId, [
    'price' => 249.00
]);

$productModel->deleteById($productId);
```

These are database CRUD methods. Do not confuse `ITORM::create()` (insert a record) with the ORM schema mode `create` (drop and recreate a table).

Similarly, `updateById()` is a database operation; it is not an HTTP method. A controller may expose it through a PUT route, but those are separate layers.

All identifiers used by the current ITORM methods are validated, and values are passed through PDO prepared statements.
