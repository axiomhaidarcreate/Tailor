<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ─── Roles ────────────────────────────────────────────────────────────
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->string('description')->nullable();
            $table->boolean('is_system')->default(false); // system roles cannot be deleted
            $table->timestamps();

            $table->unique(['organization_id', 'name', 'guard_name']);
            $table->index(['organization_id', 'is_system']);
        });

        // ─── Permissions ──────────────────────────────────────────────────────
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();   // e.g. orders.create
            $table->string('module');           // e.g. orders
            $table->string('action');           // e.g. create
            $table->string('guard_name')->default('web');
            $table->string('description')->nullable();
            $table->timestamps();

            $table->index(['module', 'action']);
        });

        // ─── Role ↔ Permission pivot ──────────────────────────────────────────
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();

            $table->primary(['role_id', 'permission_id']);
        });

        // ─── User ↔ Role assignment (scoped) ─────────────────────────────────
        Schema::create('model_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->morphs('model');   // model_type + model_id (User)
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['model_type', 'model_id', 'organization_id']);
            $table->index(['role_id', 'organization_id']);
        });

        // ─── User ↔ Direct Permission (optional override) ────────────────────
        Schema::create('model_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->morphs('model');
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_denied')->default(false); // true = explicit deny
            $table->timestamps();

            $table->index(['model_type', 'model_id', 'organization_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_permissions');
        Schema::dropIfExists('model_roles');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
