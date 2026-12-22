<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Skrynya\Laravel\Organizations\Configuration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_user', function (Blueprint $table): void {
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained(Configuration::userTable())->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['organization_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('organization_role_user', function (Blueprint $table): void {
            $table->foreignId('organization_id');
            $table->foreignId('user_id');
            $table->foreignId('organization_role_id');
            $table->foreign(['organization_id', 'user_id'])->references(['organization_id', 'user_id'])
                ->on('organization_user')->cascadeOnDelete();
            $table->organizationForeign('organization_role_id', 'organization_roles');
            $table->primary(['organization_id', 'user_id', 'organization_role_id']);
            $table->index('organization_role_id');
        });

        Schema::create('organization_role_permission', function (Blueprint $table): void {
            $table->foreignId('organization_role_id')->constrained('organization_roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('organization_permissions')->cascadeOnDelete();
            $table->primary(['organization_role_id', 'permission_id']);
            $table->index('permission_id');
        });

        Schema::create('organization_permission_user', function (Blueprint $table): void {
            $table->foreignId('organization_id');
            $table->foreignId('user_id');
            $table->foreignId('permission_id')->constrained('organization_permissions')->cascadeOnDelete();
            $table->foreign(['organization_id', 'user_id'])->references(['organization_id', 'user_id'])
                ->on('organization_user')->cascadeOnDelete();
            $table->primary(['organization_id', 'user_id', 'permission_id']);
            $table->index('permission_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_permission_user');
        Schema::dropIfExists('organization_role_permission');
        Schema::dropIfExists('organization_role_user');
        Schema::dropIfExists('organization_user');
    }
};
