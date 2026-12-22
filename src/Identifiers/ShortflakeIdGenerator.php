<?php

namespace Skrynya\Laravel\Organizations\Identifiers;

use Skrynya\Laravel\Organizations\Contracts\IdGenerator;
use Skrynya\Laravel\Shortflake\Shortflake;

final class ShortflakeIdGenerator implements IdGenerator
{
    public function __construct(private readonly Shortflake $shortflake) {}

    public function next(): int
    {
        return $this->shortflake->next();
    }
}
