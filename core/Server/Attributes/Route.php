<?php

namespace Core\Server\Attributes;

abstract class Route
{
    public function __construct(
        public readonly string $path
    ) {}
}