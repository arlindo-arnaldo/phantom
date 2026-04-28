<?php

declare(strict_types=1);

namespace Phantom\Routing;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class Middleware
{
    public function __construct(
        public readonly string $class,
        public readonly array  $options = [],
    ) {}
}
