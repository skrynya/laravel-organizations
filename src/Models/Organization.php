<?php

namespace Skrynya\Laravel\Organizations\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Organizations\Concerns\HasOrganizationIdentifier;
use Skrynya\Laravel\Organizations\Concerns\HasOrganizationTranslations;
use Skrynya\Laravel\Organizations\Configuration;
use Skrynya\Laravel\Organizations\Database\Factories\OrganizationFactory;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 */
#[Fillable(['name', 'description', 'image', 'translations'])]
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasExtraData, HasFactory, HasOrganizationIdentifier, HasOrganizationTranslations;

    protected $table = 'organizations';

    protected $attributes = ['extra' => '{}'];

    protected $appends = ['translated_name', 'translated_description'];

    protected static function newFactory(): OrganizationFactory
    {
        return OrganizationFactory::new();
    }

    /** @return BelongsToMany<Model, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(Configuration::userModel(), 'organization_user', 'organization_id', 'user_id')->withTimestamps();
    }

    /** @return HasMany<OrganizationRole, $this> */
    public function roles(): HasMany
    {
        return $this->hasMany(OrganizationRole::class);
    }
}
