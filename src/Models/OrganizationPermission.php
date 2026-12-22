<?php

namespace Skrynya\Laravel\Organizations\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Organizations\Concerns\HasOrganizationIdentifier;
use Skrynya\Laravel\Organizations\Concerns\HasOrganizationTranslations;

/** @property int $id */
#[Fillable(['name', 'guard_name', 'translations'])]
class OrganizationPermission extends Model
{
    use HasExtraData, HasOrganizationIdentifier, HasOrganizationTranslations;

    protected $table = 'organization_permissions';

    protected $attributes = ['extra' => '{}'];

    protected $appends = ['translated_name'];
}
