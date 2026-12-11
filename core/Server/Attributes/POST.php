<?php

namespace Core\Server\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
class POST extends Route
{
}