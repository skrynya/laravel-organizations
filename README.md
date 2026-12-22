# Laravel Organizations

[Українська](README.uk.md)

Organization membership, organization-specific roles and direct permissions, and reusable tenant-aware foreign keys for Laravel 13 and PHP 8.3+.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/skrynya/laravel-organizations.svg?style=flat-square)](https://packagist.org/packages/skrynya/laravel-organizations)
[![GitHub Tests Action Status](https://github.com/skrynya/laravel-organizations/actions/workflows/tests.yml/badge.svg)](https://github.com/skrynya/laravel-organizations/actions?query=workflow%3ATests+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/skrynya/laravel-organizations.svg?style=flat-square)](https://packagist.org/packages/skrynya/laravel-organizations)

## Installation

Install the package with Composer once it has been published, or use a local Composer path repository while developing it.

```bash
composer require skrynya/laravel-organizations
php artisan vendor:publish --tag=organizations-config
php artisan migrate
```

The package automatically registers its seven tables through four migrations. It does not create or modify the host application's users table, or implement global application roles. The configured users table must already exist and use a bigint primary key named `id`. The included migration filenames precede inventory migrations in a new Laravel application; for existing applications with different migration ordering, publish the migrations, order them after the user table and before dependent tables, and set `load_migrations` to `false`. Do not run both copies.

## Configuration

Publish `config/organizations.php` to set the user model and table, authentication guard, route parameter, migration loading, and an optional identifier generator. Set these before first migrating. By default, organization, role and permission identifiers are native bigint primary keys. For application-generated IDs, configure an implementation of `Skrynya\Laravel\IdGenerator\Contracts\IdGenerator`; the package then creates non-incrementing bigint keys. The generator must guarantee uniqueness across workers. Install the optional Shortflake implementation (`composer require skrynya/laravel-shortflake:^2026.12.2`), then configure:

```php
'id_generator' => \Skrynya\Laravel\Shortflake\Identifiers\ShortflakeIdGenerator::class,
```

When upgrading from the old Organizations adapter, explicitly install Shortflake and replace its old class name in the published configuration with the Shortflake package class shown above. Rebuild the Laravel configuration cache. The old adapter and interface are no longer shipped; custom generators must implement the shared IdGenerator contract shown above.

Configure the epoch, datacenter and worker identity (or an exclusive worker resolver) in the host's `config/shortflake.php`. The adapter uses the application's shared Shortflake generator, without adding any allocator table. Other identifier generators and the default bigint identity mode remain supported.

Add `Skrynya\Laravel\Organizations\Concerns\HasOrganizations` to the host user model.

## Localized display names

The package depends on `skrynya/laravel-translations`. Organizations, roles, and permissions support its locale-first JSON translation format and Eloquent helpers. Names used for permission checks remain canonical, untranslated keys.

```php
$organization->setTranslation('name', 'uk', 'Дім')->save();
$organization->translated_name;
$role->setTranslation('name', 'uk', 'Редактор')->save();
$permission->setTranslation('name', 'uk', 'Перегляд')->save();
$user->hasOrganizationPermission($organization, 'items.read');
```

The three package-owned tables always use the `translations` column. The host can configure locale fallback and publish the translations package's language resources with `php artisan vendor:publish --tag=translations-lang`.

### JSON extra metadata

Organizations, roles and permissions use the published `skrynya/laravel-json-extra` package for their existing `extra` JSON columns. Use its explicit metadata helpers; ordinary mass-assignment rules remain unchanged.

```php
$organization->setExtraKey('ui.color', 'blue')->save();
$organization->getExtraKey('ui.color');
$organization->forgetExtraKey('ui.color')->save();
```

The metadata is not used for authorization or permission keys.


## Membership and permissions

```php
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Illuminate\Support\Facades\DB;

$organization = Organization::create(['name' => 'Home']);
$organization->users()->attach($user);

$role = $organization->roles()->create(['name' => 'Editor']);
$permission = OrganizationPermission::create(['name' => 'items.read']);
$role->permissions()->attach($permission);

DB::table('organization_role_user')->insert([
    'organization_id' => $organization->id,
    'user_id' => $user->id,
    'organization_role_id' => $role->id,
]);

$user->hasOrganizationPermission($organization, 'items.read');
```

Direct permission assignments use `organization_permission_user`. Composite foreign keys prevent assigning a role from a different organization or assigning permissions to nonmembers. Removing membership revokes its role and direct permission assignments. Use host policies to authorize organization creation, membership changes, role management and permission assignment; no public write routes are registered by the package. Built-in global application permissions must remain separate.

## Active organization

```php
Route::get('/organizations/{organization}/items', ...)
    ->middleware(['auth', 'organization', 'organization.permission:items.read']);
```

The organization middleware resolves the route parameter, requires membership, and sets a request-scoped `ActiveOrganization` object. The permission middleware requires that context and checks the requested permission. Unknown/nonmember organizations return 404, and insufficient permissions return 403. The package clears the context after the request; persistent organization switching and UI belong to the host.

## Owned models and database integrity

Use the `BelongsToOrganization` trait on your models; explicitly call `forOrganization($organization)` after authorizing the organization. The trait does **not** globally scope queries; host controllers, services, jobs and policies must enforce authorization and tenant filtering.

In a migration, after declaring the entity primary key:

```php
$table->ownership();
$table->foreignId('parent_id');
$table->organizationForeign('parent_id', 'parents');
```

The `ownership()` macro creates the organization FK and a composite unique key on `(id, organization_id)`. The `organizationForeign()` macro enforces that both rows have the same organization. The macro defaults to cascading deletes. PostgreSQL supports column-specific actions such as `'set null (parent_id)'` for optional relationships without clearing the organization. For polymorphic references, enforce the organization in the host application.

For tables without an `id` column, such as pivots or revision tables, use the FK-only macro:

```php
$table->unsignedBigInteger('item_id')->primary();
$table->organizationId();
$table->organizationForeign('item_id', 'items');
```

The `organizationId()` macro adds the non-null bigint `organization_id` and cascading FK to `organizations.id`, without adding a unique or composite index. It also accepts an optional custom foreign key name: `$table->organizationId('custom_organization_fk')`. Use `ownership()` when the table has an `id` and needs the composite unique key for organization-scoped references.

## Tests

```bash
composer install
composer test
```

The package tests use a disposable SQLite database in memory. PostgreSQL dependency ordering, composite references and Shortflake integration are tested in the Skrynya application.
