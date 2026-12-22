<?php

namespace Skrynya\Laravel\Organizations\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Skrynya\Laravel\Organizations\Models\Organization;

trait BelongsToOrganization
{
    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** Explicit query scope: the caller must first authorize the organization. */
    public function scopeForOrganization(Builder $query, Organization $organization): Builder
    {
        return $query->where($this->qualifyColumn('organization_id'), $organization->getKey());
    }
}
