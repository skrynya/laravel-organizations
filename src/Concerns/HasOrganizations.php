<?php

namespace Skrynya\Laravel\Organizations\Concerns;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\OrganizationAccess;

trait HasOrganizations
{
    /** @return BelongsToMany<Organization, $this> */
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_user', 'user_id', 'organization_id')->withTimestamps();
    }

    public function hasOrganizationPermission(Organization $organization, string $permission, string $guard = 'web'): bool
    {
        return app(OrganizationAccess::class)->allows($this, $organization, $permission, $guard);
    }
}
