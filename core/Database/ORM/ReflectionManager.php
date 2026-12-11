<?php

namespace Core\Database\ORM;

use ReflectionClass;
use ReflectionNamedType;

use Core\Database\Attributes\Entity;
use Core\Database\Attributes\Id;
use Core\Database\Attributes\GeneratedValue;
use Core\Database\Attributes\Column;

class ReflectionManager
{
    public function getMetadata(string $model): array
    {
        $reflection = new ReflectionClass($model);

        // Check Entity attribute
        $entityAttributes = $reflection->getAttributes(Entity::class);

        if (empty($entityAttributes)) {
            throw new \RuntimeException(
                "Model {$model} must have #[Entity] attribute."
            );
        }

        $entity = $entityAttributes[0]->newInstance();

        $table = $entity->table ?? strtolower($reflection->getShortName());

        $this->validateIdentifier($table);

        $columns = [];
        $primaryKeyCount = 0;

        foreach ($reflection->getProperties() as $property) {

            // Ignore inherited and static properties
            if (
                $property->getDeclaringClass()->getName() !== $reflection->getName()
                || $property->isStatic()
            ) {
                continue;
            }

            $columnAttributes = $property->getAttributes(Column::class);
            $idAttributes = $property->getAttributes(Id::class);
            $generatedAttributes = $property->getAttributes(GeneratedValue::class);

            // Ignore properties that are not database columns
            if (
                empty($columnAttributes)
                && empty($idAttributes)
                && empty($generatedAttributes)
            ) {
                continue;
            }

            $type = $property->getType();

            if (!$type instanceof ReflectionNamedType || $type->isBuiltin() === false) {
                throw new \RuntimeException(
                    "Invalid type for property {$property->getName()}."
                );
            }

            $phpType = $type->getName();
            $nullable = $type->allowsNull();

            $column = !empty($columnAttributes)
                ? $columnAttributes[0]->newInstance()
                : new Column();

            $id = !empty($idAttributes);
            $generated = !empty($generatedAttributes);

            if ($id) {
                $primaryKeyCount++;
            }

            $sqlType = $column->type ?? match ($phpType) {
                'int' => 'INT',
                'float' => 'DOUBLE',
                'bool' => 'BOOLEAN',
                'string' => 'VARCHAR',
                default => throw new \RuntimeException(
                    "Unsupported PHP type: {$phpType} in {$property->getName()}."
                )
            };

            $sqlType = strtoupper($sqlType);

            if ($sqlType === 'VARCHAR') {
                $length = $column->length ?? 255;

                if ($length < 1 || $length > 65535) {
                    throw new \RuntimeException(
                        "Invalid VARCHAR length for {$property->getName()}."
                    );
                }

                $sqlType .= "({$length})";
            }

            $columns[$property->getName()] = [
                'type' => $sqlType,
                'nullable' => $id ? false : ($column->nullable || $nullable),
                'unique' => $column->unique,
                'primary' => $id,
                'auto_increment' => $generated
            ];
        }

        if ($primaryKeyCount !== 1) {
            throw new \RuntimeException(
                "Entity {$model} must define exactly one #[Id] property."
            );
        }

        return [
            'table' => $table,
            'columns' => $columns
        ];
    }

    private function validateIdentifier(string $identifier): void
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier)) {
            throw new \InvalidArgumentException(
                "Invalid SQL identifier: {$identifier}"
            );
        }
    }
}