<?php

namespace Skrynya\Laravel\Organizations;

use Illuminate\Database\Eloquent\Model;
use LogicException;

final class Configuration
{
    /** @return class-string<Model> */
    public static function userModel(): string
    {
        $model = config('organizations.user_model') ?? config('auth.providers.users.model');

        if (! is_string($model) || ! is_a($model, Model::class, true)) {
            throw new LogicException('Configure an Eloquent user model for Laravel Organizations.');
        }

        return $model;
    }

    public static function userTable(): string
    {
        $table = config('organizations.user_table');
        if (! is_string($table) || $table === '') {
            throw new LogicException('Configure the users table for Laravel Organizations.');
        }

        return $table;
    }

    public static function usesGeneratedIds(): bool
    {
        return config('organizations.id_generator') !== null;
    }
}
