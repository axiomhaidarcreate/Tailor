<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ─── Plans ────────────────────────────────────────────────────────────
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0.00);
            $table->string('currency', 3)->default('YER');
            $table->unsignedInteger('max_shops')->default(1);
            $table->unsignedInteger('max_branches')->default(1);
            $table->unsignedInteger('max_employees')->default(5);
            $table->unsignedBigInteger('storage_limit_mb')->default(500);
            $table->unsignedInteger('max_orders_per_month')->nullable(); // null = unlimited
            $table->unsignedInteger('trial_days')->default(14);
            $table->unsignedInteger('grace_period_days')->default(7);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
        });

        // ─── Plan Durations (configurable — not hardcoded) ────────────────────
        Schema::create('plan_durations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('duration_days'); // 30, 60, 90, 180, 365
            $table->string('label_ar');               // شهر, 3 أشهر, ...
            $table->string('label_en');
            $table->decimal('price', 10, 2);
            $table->decimal('discount_percent', 5, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['plan_id', 'duration_days']);
        });

        // ─── Plan Features ────────────────────────────────────────────────────
        Schema::create('plan_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->string('feature_key');   // e.g. has_reports, has_api_access
            $table->string('feature_value'); // true / false / numeric
            $table->timestamps();

            $table->unique(['plan_id', 'feature_key']);
        });

        // ─── Subscriptions ────────────────────────────────────────────────────
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained();
            $table->foreignId('plan_duration_id')->nullable()->constrained('plan_durations');
            $table->enum('status', [
                'trial',
                'pending',
                'active',
                'grace',
                'expired',
                'suspended',
                'cancelled',
                'rejected',
            ])->default('trial');
            $table->unsignedInteger('duration_days')->default(30);
            $table->decimal('amount', 10, 2)->default(0.00);
            $table->string('currency', 3)->default('YER');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index(['expires_at', 'status']);
        });

        // ─── Subscription Payments ────────────────────────────────────────────
        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_duration_id')->nullable()->constrained('plan_durations');
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('YER');
            $table->string('payment_method', 50); // bank_transfer, cash, etc.
            $table->string('reference_number')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'organization_id']);
        });

        // ─── Payment Proofs ───────────────────────────────────────────────────
        Schema::create('payment_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_payment_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size')->default(0); // bytes
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_proofs');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plan_features');
        Schema::dropIfExists('plan_durations');
        Schema::dropIfExists('plans');
    }
};
