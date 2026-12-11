<?php

namespace Core\Database\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY)]
class Column
{
    public function __construct(
        public ?string $type = null,
        public ?int $length = null,
        public bool $nullable = false,
        public bool $unique = false
    ) {}
}