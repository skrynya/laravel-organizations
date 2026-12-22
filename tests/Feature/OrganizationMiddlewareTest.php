<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Skrynya\Laravel\Organizations\ActiveOrganization;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Fixtures\User;

it('requires membership and permission and clears the active context after the request', function (): void {
    Route::get('/org/{organization}/inventory', fn () => response()->json(['id' => app(ActiveOrganization::class)->current()?->id]))
        ->middleware(['organization', 'organization.permission:inventory.read']);

    $user = User::create(['name' => 'Member']);
    $first = Organization::create(['name' => 'First']);
    $second = Organization::create(['name' => 'Second']);
    $user->organizations()->attach($first);
    $permission = OrganizationPermission::create(['name' => 'inventory.read']);

    $this->getJson('/org/'.$first->id.'/inventory')->assertUnauthorized();
    $this->actingAs($user)->getJson('/org/'.$second->id.'/inventory')->assertNotFound();
    $this->getJson('/org/'.$first->id.'/inventory')->assertForbidden();
    DB::table('organization_permission_user')->insert([
        'organization_id' => $first->id, 'user_id' => $user->id, 'permission_id' => $permission->id,
    ]);
    $this->getJson('/org/'.$first->id.'/inventory')->assertOk()->assertJson(['id' => $first->id]);
    expect(app(ActiveOrganization::class)->current())->toBeNull();

    $user->organizations()->detach($first);
    $this->getJson('/org/'.$first->id.'/inventory')->assertNotFound();
});

it('fails closed if permission middleware is used without organization selection', function (): void {
    Route::get('/missing-context', fn () => response()->json(['ok' => true]))
        ->middleware('organization.permission:inventory.read');

    $user = User::create(['name' => 'Member']);
    $this->actingAs($user)->getJson('/missing-context')->assertNotFound();
});
