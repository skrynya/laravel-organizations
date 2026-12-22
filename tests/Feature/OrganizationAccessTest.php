<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\ActiveOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Fixtures\User;

it('isolates memberships, roles and direct permissions between organizations', function (): void {
    $user = User::create(['name' => 'Member']);
    $outsider = User::create(['name' => 'Outsider']);
    $first = Organization::create(['name' => 'First']);
    $second = Organization::create(['name' => 'Second']);
    $user->organizations()->attach([$first->id, $second->id]);
    $role = $first->roles()->create(['name' => 'Manager']);
    $read = OrganizationPermission::create(['name' => 'inventory.read']);
    $write = OrganizationPermission::create(['name' => 'inventory.write']);

    $role->permissions()->attach($read);
    DB::table('organization_role_user')->insert([
        'organization_id' => $first->id, 'user_id' => $user->id, 'organization_role_id' => $role->id,
    ]);
    DB::table('organization_permission_user')->insert([
        'organization_id' => $second->id, 'user_id' => $user->id, 'permission_id' => $write->id,
    ]);

    expect($user->hasOrganizationPermission($first, 'inventory.read'))->toBeTrue()
        ->and($user->hasOrganizationPermission($second, 'inventory.read'))->toBeFalse()
        ->and($user->hasOrganizationPermission($second, 'inventory.write'))->toBeTrue()
        ->and($user->hasOrganizationPermission($first, 'inventory.write'))->toBeFalse()
        ->and($user->hasOrganizationPermission($first, 'inventory.read', 'api'))->toBeFalse()
        ->and($outsider->hasOrganizationPermission($first, 'inventory.read'))->toBeFalse();

    expect(fn () => DB::table('organization_role_user')->insert([
        'organization_id' => $second->id, 'user_id' => $user->id, 'organization_role_id' => $role->id,
    ]))->toThrow(QueryException::class);
    expect(fn () => DB::table('organization_permission_user')->insert([
        'organization_id' => $first->id, 'user_id' => $outsider->id, 'permission_id' => $read->id,
    ]))->toThrow(QueryException::class);

    $user->organizations()->detach($first);
    expect($user->hasOrganizationPermission($first, 'inventory.read'))->toBeFalse()
        ->and($user->hasOrganizationPermission($second, 'inventory.write'))->toBeTrue();

    $user->delete();
    $this->assertDatabaseHas('organizations', ['id' => $first->id]);
    $this->assertDatabaseMissing('organization_permission_user', ['user_id' => $user->id]);
});

it('scopes the role model explicitly to an organization', function (): void {
    $first = Organization::create(['name' => 'First']);
    $second = Organization::create(['name' => 'Second']);
    $one = $first->roles()->create(['name' => 'Editor']);
    $second->roles()->create(['name' => 'Editor']);

    expect($one->newQuery()->forOrganization($first)->pluck('id')->all())->toBe([$one->id]);
});

it('rejects nonmembers and does not preserve the previous active organization after rejection', function (): void {
    $user = User::create(['name' => 'Member']);
    $first = Organization::create(['name' => 'First']);
    $second = Organization::create(['name' => 'Second']);
    $user->organizations()->attach($first);
    $active = app(ActiveOrganization::class);
    $active->select($user, $first);
    expect($active->current()->getKey())->toBe($first->id);

    expect(fn () => $active->select($user, $second))->toThrow(AuthorizationException::class);
    expect($active->current())->toBeNull();
});
