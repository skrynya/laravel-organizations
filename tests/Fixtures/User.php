<?php

namespace Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Skrynya\Laravel\Organizations\Concerns\HasOrganizations;

class User extends Authenticatable
{
    use HasOrganizations;

    protected $table = 'users';

    protected $fillable = ['name'];
}
