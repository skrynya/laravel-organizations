<?php

namespace Skrynya\Laravel\Organizations\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Organizations\Concerns\HasOrganizationIdentifier;
use Skrynya\Laravel\Organizations\Concerns\HasOrganizationTranslations;

/** @property int $id */
#[Fillable(['name', 'guard_name', 'translations'])]
class OrganizationRole extends Model
{
    use BelongsToOrganization, HasExtraData, HasOrganizationIdentifier, HasOrganizationTranslations;

    protected $table = 'organization_roles';

    protected $attributes = ['extra' => '{}'];

    protected $appends = ['translated_name'];

    /** @return BelongsToMany<OrganizationPermission, $this> */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(OrganizationPermission::class, 'organization_role_permission', 'organization_role_id', 'permission_id');
    }
}
