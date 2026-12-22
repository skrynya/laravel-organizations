<?php

namespace Skrynya\Laravel\Organizations\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Skrynya\Laravel\Organizations\Models\Organization;

/** @extends Factory<Organization> */
class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['name' => fake()->company()];
    }
}
