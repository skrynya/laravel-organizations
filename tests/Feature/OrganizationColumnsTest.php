<?php

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Skrynya\Laravel\Organizations\Models\Organization;

it('creates a cascading organization foreign key for a table without an id', function (): void {
    Schema::create('revision_examples', function (Blueprint $table): void {
        $table->unsignedBigInteger('item_id')->primary();
        $table->organizationId('revision_examples_org_fk');
    });

    expect(Schema::hasColumn('revision_examples', 'id'))->toBeFalse();
    expect(collect(Schema::getIndexes('revision_examples'))->pluck('columns')->all())->toBe([['item_id']]);

    $organization = Organization::create(['name' => 'Owner']);
    DB::table('revision_examples')->insert(['item_id' => 1, 'organization_id' => $organization->id]);
    expect(fn () => DB::table('revision_examples')->insert([
        'item_id' => 2,
        'organization_id' => $organization->id + 1000,
    ]))->toThrow(QueryException::class);

    $organization->delete();
    expect(DB::table('revision_examples')->count())->toBe(0);
});

it('preserves the ownership composite index and prevents references across organizations', function (): void {
    Schema::create('parent_examples', function (Blueprint $table): void {
        $table->id();
        $table->ownership();
    });

    Schema::create('child_examples', function (Blueprint $table): void {
        $table->unsignedBigInteger('parent_id')->primary();
        $table->organizationId();
        $table->organizationForeign('parent_id', 'parent_examples');
    });

    $first = Organization::create(['name' => 'First']);
    $second = Organization::create(['name' => 'Second']);
    DB::table('parent_examples')->insert(['id' => 1, 'organization_id' => $first->id]);
    expect(fn () => DB::table('child_examples')->insert([
        'parent_id' => 1, 'organization_id' => $second->id,
    ]))->toThrow(QueryException::class);
    DB::table('child_examples')->insert(['parent_id' => 1, 'organization_id' => $first->id]);
    $first->delete();
    expect(DB::table('child_examples')->count())->toBe(0);
    expect(DB::table('parent_examples')->count())->toBe(0);
});
