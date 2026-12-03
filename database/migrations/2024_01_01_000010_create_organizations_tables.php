<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ─── Organizations (Tenants) ───────────────────────────────────────────
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('currency', 3)->default('YER');
            $table->string('locale', 5)->default('ar');
            $table->string('timezone', 50)->default('Asia/Aden');
            $table->string('logo')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('website')->nullable();
            $table->json('settings')->nullable();
            $table->enum('status', ['active', 'suspended', 'trial', 'expired'])->default('trial');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'owner_id']);
        });

        // ─── Organization Members ──────────────────────────────────────────────
        Schema::create('organization_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_owner')->default(false);
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'user_id']);
            $table->index(['organization_id', 'is_owner']);
        });

        // ─── Organization Settings ─────────────────────────────────────────────
        Schema::create('organization_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('currency', 3)->default('YER');
            $table->string('locale', 5)->default('ar');
            $table->string('timezone', 50)->default('Asia/Aden');
            $table->json('order_statuses')->nullable();
            $table->json('notification_settings')->nullable();
            $table->boolean('require_advance_payment')->default(false);
            $table->decimal('default_tax_rate', 5, 2)->default(0.00);
            $table->string('invoice_prefix', 10)->default('INV');
            $table->string('order_prefix', 10)->default('ORD');
            $table->timestamps();
        });

        // ─── Shops ────────────────────────────────────────────────────────────
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'is_active']);
        });

        // ─── Branches ─────────────────────────────────────────────────────────
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['shop_id', 'is_active']);
            $table->index(['organization_id', 'shop_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
        Schema::dropIfExists('shops');
        Schema::dropIfExists('organization_settings');
        Schema::dropIfExists('organization_members');
        Schema::dropIfExists('organizations');
    }
};
