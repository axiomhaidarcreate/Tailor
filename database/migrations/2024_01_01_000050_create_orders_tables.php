<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ─── Services ─────────────────────────────────────────────────────────
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('category', 50)->nullable(); // sewing, alteration, embroidery...
            $table->decimal('base_price', 10, 2)->default(0.00);
            $table->string('currency', 3)->default('YER');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['organization_id', 'is_active']);
        });

        // ─── Service Prices (per branch / per garment type) ────────────────────
        Schema::create('service_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('garment_type', 50)->nullable();
            $table->decimal('price', 10, 2);
            $table->timestamps();

            $table->index(['service_id', 'branch_id', 'garment_type']);
        });

        // ─── Order Statuses (configurable per org) ────────────────────────────
        Schema::create('order_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('key', 50);       // e.g. new, cutting, sewing
            $table->string('label_ar');
            $table->string('label_en');
            $table->string('color', 20)->default('#6B7280');  // tailwind color / hex
            $table->boolean('is_terminal')->default(false);   // delivered / cancelled
            $table->boolean('is_cancellation')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['organization_id', 'key']);
        });

        // ─── Orders ───────────────────────────────────────────────────────────
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('assigned_tailor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->string('order_number')->unique();
            $table->string('garment_type', 50)->nullable();
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->decimal('advance_paid', 12, 2)->default(0.00);
            $table->decimal('remaining_balance', 12, 2)->default(0.00);
            $table->string('currency', 3)->default('YER');
            $table->string('current_status', 50)->default('new');
            $table->date('expected_delivery_date')->nullable();
            $table->date('actual_delivery_date')->nullable();
            $table->text('notes')->nullable();
            $table->text('fabric_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'current_status']);
            $table->index(['organization_id', 'customer_id']);
            $table->index(['branch_id', 'current_status']);
            $table->index(['assigned_tailor_id', 'current_status']);
            $table->index(['expected_delivery_date', 'current_status']);
        });

        // ─── Order Items ──────────────────────────────────────────────────────
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_measurement_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->string('garment_type', 50)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2)->default(0.00);
            $table->decimal('discount', 10, 2)->default(0.00);
            $table->decimal('total_price', 10, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('order_id');
        });

        // ─── Order Services (linked services per item) ────────────────────────
        Schema::create('order_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_id')->constrained();
            $table->decimal('price', 10, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'service_id']);
        });

        // ─── Order Status History ─────────────────────────────────────────────
        Schema::create('order_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by')->constrained('users');
            $table->string('from_status', 50)->nullable();
            $table->string('to_status', 50);
            $table->text('notes')->nullable();
            $table->timestamp('changed_at');
            $table->timestamps();

            $table->index(['order_id', 'changed_at']);
        });

        // ─── Attachments (polymorphic) ────────────────────────────────────────
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->morphs('attachable');      // order, customer, subscription_payment...
            $table->foreignId('uploaded_by')->constrained('users');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('label')->nullable();
            $table->timestamps();
            // morphs() auto-creates attachable_type + attachable_id index
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('order_status_history');
        Schema::dropIfExists('order_services');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('order_statuses');
        Schema::dropIfExists('service_prices');
        Schema::dropIfExists('services');
    }
};
