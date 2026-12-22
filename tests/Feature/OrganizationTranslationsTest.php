<?php

use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Fixtures\User;

it('localizes organization, role and permission display values without altering authorization keys', function (): void {
    $user = User::create(['name' => 'Member']);
    $organization = Organization::create([
        'name' => 'Home',
        'description' => 'Storage',
        'translations' => ['uk' => ['name' => 'Дім', 'description' => 'Сховище']],
    ]);
    $organization->users()->attach($user);
    $role = $organization->roles()->create(['name' => 'Editor', 'translations' => ['uk' => ['name' => 'Редактор']]]);
    $permission = OrganizationPermission::create(['name' => 'inventory.read', 'translations' => ['uk' => ['name' => 'Перегляд']]]);
    $role->permissions()->attach($permission);
    DB::table('organization_role_user')->insert([
        'organization_id' => $organization->id, 'user_id' => $user->id, 'organization_role_id' => $role->id,
    ]);

    app()->setLocale('uk');

    expect($organization->fresh()->translated_name)->toBe('Дім')
        ->and($organization->fresh()->translated_description)->toBe('Сховище')
        ->and($role->fresh()->translated_name)->toBe('Редактор')
        ->and($permission->fresh()->translated_name)->toBe('Перегляд')
        ->and($permission->fresh()->name)->toBe('inventory.read')
        ->and($user->hasOrganizationPermission($organization, 'inventory.read'))->toBeTrue()
        ->and($user->hasOrganizationPermission($organization, 'Перегляд'))->toBeFalse();

    config(['translations.column' => 'custom_column']);
    $organization->setTranslation('name', 'uk', 'Будинок')->save();

    expect($organization->fresh()->translated_name)->toBe('Будинок');
});
