<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ─── Customers ────────────────────────────────────────────────────────
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('phone_secondary')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('gender', 10)->nullable();
            $table->date('birth_date')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('outstanding_balance', 12, 2)->default(0.00);
            $table->string('currency', 3)->default('YER');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'phone']);
            $table->index(['organization_id', 'name']);
            $table->index(['organization_id', 'shop_id']);
        });

        // ─── Measurement Templates ─────────────────────────────────────────────
        Schema::create('measurement_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('garment_type', 50);  // shirt, pants, suit, dress, traditional, custom
            $table->string('unit', 10)->default('cm');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['organization_id', 'garment_type', 'is_active'], 'meas_tpl_org_garment_active_idx');
        });

        // ─── Measurement Fields ────────────────────────────────────────────────
        Schema::create('measurement_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('measurement_templates')->cascadeOnDelete();
            $table->string('field_key', 50);      // machine-readable key
            $table->string('field_label_ar');
            $table->string('field_label_en');
            $table->string('unit', 10)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_required')->default(false);
            $table->timestamps();

            $table->unique(['template_id', 'field_key']);
        });

        // ─── Customer Measurements (a snapshot at a point in time) ─────────────
        Schema::create('customer_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->constrained('measurement_templates');
            $table->foreignId('recorded_by')->constrained('users');
            $table->string('label')->nullable();  // optional label: "2024 Summer"
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'template_id']);
        });

        // ─── Measurement Values ────────────────────────────────────────────────
        Schema::create('measurement_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_measurement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('field_id')->constrained('measurement_fields');
            $table->decimal('value', 8, 2);
            $table->timestamps();

            $table->unique(['customer_measurement_id', 'field_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('measurement_values');
        Schema::dropIfExists('customer_measurements');
        Schema::dropIfExists('measurement_fields');
        Schema::dropIfExists('measurement_templates');
        Schema::dropIfExists('customers');
    }
};
