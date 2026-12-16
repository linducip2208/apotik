<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->string('document_original_name')->nullable()->after('document_path');
            $table->timestamp('document_uploaded_at')->nullable()->after('document_original_name');
        });

        Schema::table('supplier_return_items', function (Blueprint $table) {
            $table->foreignId('batch_id')->nullable()->after('product_id')
                ->constrained('product_batches')->nullOnDelete();
            $table->string('disposition', 30)->default('return_to_supplier')->after('reason');
        });
    }

    public function down(): void
    {
        Schema::table('supplier_return_items', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
            $table->dropColumn(['batch_id', 'disposition']);
        });
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn(['document_original_name', 'document_uploaded_at']);
        });
    }
};
