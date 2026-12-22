<?php

namespace Skrynya\Laravel\Organizations\Contracts;

interface IdGenerator
{
    public function next(): int;
}
