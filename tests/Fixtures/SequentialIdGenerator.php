<?php

namespace Tests\Fixtures;

use Skrynya\Laravel\IdGenerator\Contracts\IdGenerator;

final class SequentialIdGenerator implements IdGenerator
{
    private int $id = 10000;

    public function next(): int
    {
        return ++$this->id;
    }
}
