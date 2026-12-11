<?php

namespace Core\Server\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
class GET extends Route
{
}