<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Skrynya\Laravel\Organizations\Database\Schema\OrganizationColumns;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_permissions', function (Blueprint $table): void {
            OrganizationColumns::identifier($table);
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->translations();
            $table->extra();
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_permissions');
    }
};
