<?php

namespace Skrynya\Laravel\Organizations\Concerns;

use Illuminate\Database\Eloquent\Model;
use LogicException;
use Skrynya\Laravel\Organizations\Configuration;
use Skrynya\Laravel\Organizations\Contracts\IdGenerator;

trait HasOrganizationIdentifier
{
    public function getIncrementing(): bool
    {
        return ! Configuration::usesGeneratedIds();
    }

    public static function bootHasOrganizationIdentifier(): void
    {
        static::creating(function (Model $model): void {
            if (! Configuration::usesGeneratedIds() || $model->getKey() !== null) {
                return;
            }

            $generator = app(config('organizations.id_generator'));
            if (! $generator instanceof IdGenerator) {
                throw new LogicException('The organization ID generator must implement IdGenerator.');
            }

            $model->setAttribute($model->getKeyName(), $generator->next());
        });
    }
}
