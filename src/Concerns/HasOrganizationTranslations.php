<?php

namespace Skrynya\Laravel\Organizations\Concerns;

use Skrynya\Laravel\Translations\Concerns\HasTranslations;

trait HasOrganizationTranslations
{
    use HasTranslations;

    protected function translationColumn(): string
    {
        // These package-owned migrations always use this column.
        return 'translations';
    }
}
