<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------------------
        // 1. Pharmacy master data on products
        // ------------------------------------------------------------------
        Schema::table('products', function (Blueprint $table) {
            $table->string('generic_name')->nullable()->after('name');
            $table->text('active_ingredients')->nullable()->after('generic_name');
            $table->string('strength', 100)->nullable()->after('active_ingredients');
            $table->string('dosage_form', 100)->nullable()->after('strength');
            $table->string('manufacturer')->nullable()->after('dosage_form');
            $table->string('registration_number', 100)->nullable()->after('manufacturer');
            $table->text('storage_instructions')->nullable()->after('registration_number');
            $table->string('prescription_class', 40)->default('bebas')->after('storage_instructions');
            $table->boolean('requires_prescription')->default(false)->after('prescription_class');
            $table->boolean('batch_tracked')->default(false)->after('requires_prescription');
            $table->foreignId('purchase_unit_id')->nullable()->after('unit_id')->constrained('units')->nullOnDelete();
            $table->foreignId('selling_unit_id')->nullable()->after('purchase_unit_id')->constrained('units')->nullOnDelete();
            $table->boolean('taxable')->default(true)->after('selling_price');
            $table->decimal('tax_rate', 5, 2)->nullable()->after('taxable');
        });

        // ------------------------------------------------------------------
        // 2. Batch / lot inventory
        // ------------------------------------------------------------------
        Schema::create('product_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('batch_number', 120);
            $table->date('expiry_date');
            $table->date('received_date')->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('purchase_order_item_id')->nullable()->constrained('purchase_order_items')->nullOnDelete();
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('selling_price', 15, 2)->nullable();
            $table->decimal('quantity_received', 15, 3)->default(0);
            $table->decimal('quantity_available', 15, 3)->default(0);
            $table->decimal('quantity_quarantined', 15, 3)->default(0);
            $table->string('status', 30)->default('active');
            $table->text('status_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['outlet_id', 'product_id', 'batch_number', 'expiry_date'], 'product_batches_unique_lot');
            $table->index(['outlet_id', 'product_id', 'status', 'expiry_date'], 'product_batches_fefo_idx');
            $table->index(['outlet_id', 'expiry_date'], 'product_batches_expiry_idx');
        });

        // ------------------------------------------------------------------
        // 3. Prescriptions
        // ------------------------------------------------------------------
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->string('prescription_number', 80)->unique();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('patient_name');
            $table->unsignedSmallInteger('patient_age')->nullable();
            $table->string('patient_gender', 20)->nullable();
            $table->string('patient_phone', 40)->nullable();
            $table->string('practitioner_name');
            $table->string('practitioner_license_number', 100)->nullable();
            $table->date('prescribed_date');
            $table->string('status', 30)->default('draft');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('document_path')->nullable();
            $table->text('notes')->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['outlet_id', 'status'], 'prescriptions_outlet_status_idx');
        });

        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained('prescriptions')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('medicine_name');
            $table->string('strength', 100)->nullable();
            $table->string('dosage', 100)->nullable();
            $table->string('frequency', 100)->nullable();
            $table->string('duration', 100)->nullable();
            $table->decimal('quantity_prescribed', 15, 3);
            $table->decimal('quantity_dispensed', 15, 3)->default(0);
            $table->boolean('refill_allowed')->default(false);
            $table->unsignedSmallInteger('refill_count')->default(0);
            $table->text('instructions')->nullable();
            $table->timestamps();
        });

        Schema::create('prescription_dispensings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained('prescriptions')->cascadeOnDelete();
            $table->foreignId('prescription_item_id')->constrained('prescription_items')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->foreignId('dispensed_by')->constrained('users')->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->timestamp('dispensed_at');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['prescription_id', 'prescription_item_id'], 'presc_dispensing_idx');
        });

        // ------------------------------------------------------------------
        // 4. Compounding (racikan)
        // ------------------------------------------------------------------
        Schema::create('compounding_preparations', function (Blueprint $table) {
            $table->id();
            $table->string('preparation_number', 80)->unique();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('prescription_id')->constrained('prescriptions')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('preparation_type', 40)->default('puyer');
            $table->string('name');
            $table->decimal('quantity', 15, 3)->default(1);
            $table->string('unit_label', 60)->nullable();
            $table->decimal('packaging_cost', 15, 2)->default(0);
            $table->decimal('service_fee', 15, 2)->default(0);
            $table->decimal('ingredient_cost', 15, 2)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->decimal('price', 15, 2)->default(0);
            $table->string('status', 30)->default('draft');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('dispensed_at')->nullable();
            $table->foreignId('dispensed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['outlet_id', 'status'], 'compounding_outlet_status_idx');
        });

        Schema::create('compounding_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compounding_preparation_id')->constrained('compounding_preparations')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('base_quantity', 15, 3);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('compounding_consumptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compounding_preparation_id')->constrained('compounding_preparations')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('product_batches')->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_cost', 15, 2);
            $table->decimal('total_cost', 15, 2);
            $table->timestamps();
            $table->unique(['compounding_preparation_id', 'batch_id'], 'compounding_consumption_unique');
        });

        // ------------------------------------------------------------------
        // 5. Order extensions for batch COGS + prescription
        // ------------------------------------------------------------------
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('prescription_id')->nullable()->after('customer_id')->constrained('prescriptions')->nullOnDelete();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('prescription_item_id')->nullable()->after('product_variant_id')->constrained('prescription_items')->nullOnDelete();
            $table->decimal('cogs_total', 15, 2)->default(0)->after('subtotal');
        });

        Schema::create('order_item_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained('product_batches')->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_cost', 15, 2);
            $table->decimal('total_cost', 15, 2);
            $table->timestamps();
            $table->index('order_item_id');
        });

        // ------------------------------------------------------------------
        // 6. Pharmacy stock ledger + batch-aware stock movement
        // ------------------------------------------------------------------
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('batch_id')->nullable()->after('product_variant_id')->constrained('product_batches')->nullOnDelete();
            $table->decimal('unit_cost', 15, 2)->nullable()->after('quantity');
        });

        Schema::create('inventory_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('product_batches')->nullOnDelete();
            $table->string('type', 40);
            $table->decimal('quantity_in', 15, 3)->default(0);
            $table->decimal('quantity_out', 15, 3)->default(0);
            $table->decimal('balance_after', 15, 3)->default(0);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('idempotency_key', 140)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['outlet_id', 'product_id', 'batch_id'], 'inventory_ledgers_scope_idx');
            $table->index(['reference_type', 'reference_id'], 'inventory_ledgers_ref_idx');
        });

        // ------------------------------------------------------------------
        // 7. Procurement receiving (partial + batch registration)
        // ------------------------------------------------------------------
        Schema::create('purchase_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 80)->unique();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('received_date');
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['purchase_order_id', 'outlet_id'], 'purchase_receipts_po_idx');
        });

        Schema::create('purchase_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_receipt_id')->constrained('purchase_receipts')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->constrained('purchase_order_items')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('product_batches')->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_price', 15, 2);
            $table->timestamps();
        });

        // ------------------------------------------------------------------
        // 8. Return traceability (batch exact restoration)
        // ------------------------------------------------------------------
        Schema::table('return_items', function (Blueprint $table) {
            $table->string('disposition', 30)->default('sellable')->after('quantity');
            $table->text('disposition_notes')->nullable()->after('disposition');
        });

        Schema::create('return_item_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_item_id')->constrained('return_items')->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained('product_batches')->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->string('disposition', 30)->default('sellable');
            $table->timestamps();
        });

        // ------------------------------------------------------------------
        // 9. Pharmacy permissions (idempotent for existing installations)
        // ------------------------------------------------------------------
        if (Schema::hasTable('permissions')) {
            $now = now();
            $defs = [
                ['name' => 'Lihat Farmasi', 'slug' => 'view-farmasi', 'group' => 'farmasi'],
                ['name' => 'Buat Farmasi', 'slug' => 'create-farmasi', 'group' => 'farmasi'],
                ['name' => 'Edit Farmasi', 'slug' => 'edit-farmasi', 'group' => 'farmasi'],
                ['name' => 'Hapus Farmasi', 'slug' => 'delete-farmasi', 'group' => 'farmasi'],
                ['name' => 'Verifikasi Resep', 'slug' => 'verify-prescription', 'group' => 'farmasi'],
                ['name' => 'Serahkan Resep', 'slug' => 'dispense-prescription', 'group' => 'farmasi'],
                ['name' => 'Verifikasi Racikan', 'slug' => 'verify-compounding', 'group' => 'farmasi'],
                ['name' => 'Serahkan Racikan', 'slug' => 'dispense-compounding', 'group' => 'farmasi'],
            ];
            foreach ($defs as $def) {
                DB::table('permissions')->updateOrInsert(
                    ['slug' => $def['slug']],
                    ['name' => $def['name'], 'group' => $def['group'], 'updated_at' => $now, 'created_at' => $now]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('return_item_batches');
        Schema::table('return_items', function (Blueprint $table) {
            $table->dropColumn(['disposition', 'disposition_notes']);
        });
        Schema::dropIfExists('purchase_receipt_items');
        Schema::dropIfExists('purchase_receipts');
        Schema::dropIfExists('inventory_ledgers');
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
            $table->dropColumn(['batch_id', 'unit_cost']);
        });
        Schema::dropIfExists('order_item_batches');
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['prescription_item_id']);
            $table->dropColumn(['prescription_item_id', 'cogs_total']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['prescription_id']);
            $table->dropColumn('prescription_id');
        });
        Schema::dropIfExists('compounding_consumptions');
        Schema::dropIfExists('compounding_ingredients');
        Schema::dropIfExists('compounding_preparations');
        Schema::dropIfExists('prescription_dispensings');
        Schema::dropIfExists('prescription_items');
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('product_batches');
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['purchase_unit_id']);
            $table->dropForeign(['selling_unit_id']);
            $table->dropColumn([
                'generic_name', 'active_ingredients', 'strength', 'dosage_form',
                'manufacturer', 'registration_number', 'storage_instructions',
                'prescription_class', 'requires_prescription', 'batch_tracked',
                'purchase_unit_id', 'selling_unit_id', 'tax_rate', 'taxable',
            ]);
        });
    }
};
