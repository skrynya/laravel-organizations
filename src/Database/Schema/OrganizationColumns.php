<?php

namespace Skrynya\Laravel\Organizations\Database\Schema;

use Illuminate\Database\Schema\Blueprint;
use Skrynya\Laravel\Organizations\Configuration;

final class OrganizationColumns
{
    public static function register(): void
    {
        Blueprint::macro('ownership', function (): void {
            /** @var Blueprint $this */
            $this->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $this->unique(['id', 'organization_id']);
        });

        Blueprint::macro('organizationForeign', function (string $column, string $relatedTable, string $onDelete = 'cascade'): void {
            /** @var Blueprint $this */
            $this->foreign([$column, 'organization_id'])
                ->references(['id', 'organization_id'])->on($relatedTable)->onDelete($onDelete);
        });
    }

    public static function identifier(Blueprint $table): void
    {
        if (Configuration::usesGeneratedIds()) {
            $table->unsignedBigInteger('id')->primary();
        } else {
            $table->id();
        }
    }
}
