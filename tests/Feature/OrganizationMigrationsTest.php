<?php

use Illuminate\Support\Facades\Schema;
use Skrynya\Laravel\IdGenerator\Contracts\IdGenerator;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Skrynya\Laravel\Shortflake\Identifiers\ShortflakeIdGenerator;
use Skrynya\Laravel\Shortflake\Shortflake;
use Tests\Fixtures\SequentialIdGenerator;

it('rolls back all seven package tables without dropping the host user table', function (): void {
    $this->artisan('migrate:rollback', ['--force' => true])->assertExitCode(0);

    expect(Schema::hasTable('users'))->toBeTrue();
    foreach (['organizations', 'organization_roles', 'organization_permissions', 'organization_user', 'organization_role_user', 'organization_permission_user', 'organization_role_permission'] as $table) {
        expect(Schema::hasTable($table))->toBeFalse();
    }

    $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
    expect(Organization::create(['name' => 'Fresh'])->id)->toBeGreaterThan(0);
});

it('supports a non-incrementing application supplied identifier generator', function (): void {
    $this->artisan('migrate:rollback', ['--force' => true])->assertExitCode(0);
    config(['organizations.id_generator' => SequentialIdGenerator::class]);
    app()->singleton(SequentialIdGenerator::class);
    $this->artisan('migrate', ['--force' => true])->assertExitCode(0);

    $first = Organization::create(['name' => 'Generated']);
    $role = $first->roles()->create(['name' => 'Manager']);
    expect($first->id)->toBe(10001)
        ->and($role->id)->toBe(10002)
        ->and($first->getIncrementing())->toBeFalse();
});

it('uses the published Shortflake generator for organization, role and permission IDs', function (): void {
    $this->artisan('migrate:rollback', ['--force' => true])->assertExitCode(0);
    config([
        'organizations.id_generator' => ShortflakeIdGenerator::class,
        'shortflake.datacenter_id' => 7,
        'shortflake.worker_id' => 9,
    ]);
    $this->artisan('migrate', ['--force' => true])->assertExitCode(0);

    $organization = Organization::create(['name' => 'Generated organization']);
    $role = $organization->roles()->create(['name' => 'Editor']);
    $permission = OrganizationPermission::create(['name' => 'inventory.read']);
    $generator = app(Shortflake::class);

    expect($organization->getIncrementing())->toBeFalse()
        ->and($role->getIncrementing())->toBeFalse()
        ->and($permission->getIncrementing())->toBeFalse()
        ->and($role->id)->toBeGreaterThan($organization->id)
        ->and($permission->id)->toBeGreaterThan($role->id)
        ->and($permission->id)->toBeLessThanOrEqual(Shortflake::MAX)
        ->and($generator->decode($permission->id)['datacenter_id'])->toBe(7)
        ->and($generator->decode($permission->id)['worker_id'])->toBe(9)
        ->and(Schema::hasTable('shortflake_state'))->toBeFalse();
});

it('supports JSON extra metadata on organizations, roles and permissions without changing permission keys', function (): void {
    $organization = Organization::create(['name' => 'Home']);
    $role = $organization->roles()->create(['name' => 'Editor']);
    $permission = OrganizationPermission::create(['name' => 'inventory.read']);

    foreach ([$organization, $role, $permission] as $model) {
        $model->setExtraKey('ui.color', 'blue')->save();
        $fresh = $model->fresh();

        expect($fresh->getExtraKey('ui.color'))->toBe('blue')
            ->and($fresh->extra)->toBe(['ui' => ['color' => 'blue']]);
        $fresh->forgetExtraKey('ui.color')->save();
        expect($fresh->fresh()->hasExtraKey('ui.color'))->toBeFalse();
    }

    expect($permission->fresh()->name)->toBe('inventory.read');
});

it('uses only the shared contract for custom identifier generators', function (): void {
    $this->artisan('migrate:rollback', ['--force' => true])->assertExitCode(0);
    $generator = new class implements IdGenerator
    {
        public function next(): int
        {
            return 10001;
        }
    };
    app()->instance($generator::class, $generator);
    config(['organizations.id_generator' => $generator::class]);
    $this->artisan('migrate', ['--force' => true])->assertExitCode(0);

    expect($generator)->toBeInstanceOf(IdGenerator::class)
        ->and(Organization::create(['name' => 'Custom generator'])->id)->toBe(10001)
        ->and(class_exists('Skrynya\Laravel\Organizations\Identifiers\ShortflakeIdGenerator'))->toBeFalse()
        ->and(interface_exists('Skrynya\Laravel\Organizations\Contracts\IdGenerator'))->toBeFalse();
});
