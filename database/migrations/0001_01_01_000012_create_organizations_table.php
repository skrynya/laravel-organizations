<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Skrynya\Laravel\Organizations\Configuration;
use Skrynya\Laravel\Organizations\Database\Schema\OrganizationColumns;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table): void {
            OrganizationColumns::identifier($table);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->translations();
            $table->extra();
            $table->foreignId('created_by_id')->nullable()->constrained(Configuration::userTable())->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained(Configuration::userTable())->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
