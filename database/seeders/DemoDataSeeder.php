<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Services\JournalService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Seeder demo ringkas untuk apotek (akun login, outlet, satuan, metode bayar,
 * pengaturan). Tidak lagi membuat katalog/transaksi retail yang sudah dihapus.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Pengaman production: seeder ini memuat akun berkata sandi lemah
        // (password) dan melakukan truncate beberapa tabel. Hanya boleh jalan
        // bila diizinkan eksplisit (POS_ALLOW_DEMO_SEED=true) atau di luar
        // environment production.
        if (app()->environment('production') && ! config('pos.allow_demo_seed')) {
            $this->command?->warn('DemoDataSeeder dilewati di production (set POS_ALLOW_DEMO_SEED=true untuk memaksa).');

            return;
        }

        $now = now();

        JournalService::seedDefaultCOA();

        Schema::disableForeignKeyConstraints();

        $tables = [
            'product_batches', 'inventory_ledgers',
            'prescriptions', 'prescription_items', 'prescription_dispensings',
            'compounding_preparations', 'compounding_ingredients', 'compounding_consumptions',
            'order_item_batches', 'return_item_batches',
            'purchase_receipts', 'purchase_receipt_items',
            'products', 'product_variants',
            'order_items', 'payments', 'orders',
            'stock_movements', 'purchase_order_items', 'purchase_orders',
            'stock_transfer_items', 'stock_transfers',
            'stock_opname_items', 'stock_opnames',
            'customers', 'suppliers',
            'categories', 'brands', 'units', 'payment_methods', 'providers',
            'system_settings', 'user_outlet', 'role_user', 'audit_logs',
            'outlets', 'users',
        ];
        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }

        Schema::enableForeignKeyConstraints();

        $this->seedUsers($now);
        $this->seedOutlets($now);
        $this->seedCategories($now);
        $this->seedUnits($now);
        $this->seedProviders($now);
        $this->seedPaymentMethods($now);
        $this->seedSystemSettings($now);
        $this->seedUserOutlet($now);

        $this->command?->info('Demo apotek seeded: 5 user, 3 outlet, 9 satuan, 6 metode pembayaran, pengaturan farmasi.');
    }

    private function seedUsers($now): void
    {
        DB::table('users')->insert([
            ['name' => 'Budi Hartono', 'email' => 'owner@pos-retail.test', 'email_verified_at' => $now, 'password' => bcrypt('password'), 'role' => 'owner', 'active' => true, 'remember_token' => Str::random(10), 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Sari Dewi', 'email' => 'manager@pos-retail.test', 'email_verified_at' => $now, 'password' => bcrypt('password'), 'role' => 'manager', 'active' => true, 'remember_token' => Str::random(10), 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Agus Prasetyo', 'email' => 'admin@pos-retail.test', 'email_verified_at' => $now, 'password' => bcrypt('password'), 'role' => 'admin', 'active' => true, 'remember_token' => Str::random(10), 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Rina Safitri', 'email' => 'kasir@pos-retail.test', 'email_verified_at' => $now, 'password' => bcrypt('password'), 'role' => 'kasir', 'active' => true, 'remember_token' => Str::random(10), 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Doni Kusuma', 'email' => 'gudang@pos-retail.test', 'email_verified_at' => $now, 'password' => bcrypt('password'), 'role' => 'gudang', 'active' => true, 'remember_token' => Str::random(10), 'created_at' => $now, 'updated_at' => $now],
        ]);

        $roleMap = Role::pluck('id', 'slug');
        foreach (User::all() as $user) {
            $roleSlug = $user->role;
            if ($roleSlug && isset($roleMap[$roleSlug])) {
                $user->roles()->sync([$roleMap[$roleSlug]]);
            }
        }
    }

    private function seedOutlets($now): void
    {
        DB::table('outlets')->insert([
            ['name' => 'Apotek Pusat', 'code' => 'AP001', 'address' => 'Jl. Kesehatan No. 10, Yogyakarta', 'phone' => '0274-555001', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Apotek Cabang Timur', 'code' => 'AP002', 'address' => 'Jl. Raya Timur KM 5, Klaten', 'phone' => '0272-555002', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Apotek Cabang Barat', 'code' => 'AP003', 'address' => 'Jl. Raya Barat KM 8, Sleman', 'phone' => '0274-555003', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    private function seedCategories($now): void
    {
        DB::table('categories')->insert([
            ['name' => 'Obat Bebas', 'slug' => 'obat-bebas', 'description' => 'Obat tanpa resep', 'parent_id' => null, 'outlet_id' => null, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Obat Keras', 'slug' => 'obat-keras', 'description' => 'Obat dengan resep dokter', 'parent_id' => null, 'outlet_id' => null, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Alat Kesehatan', 'slug' => 'alat-kesehatan', 'description' => 'Alat kesehatan & perlengkapan medis', 'parent_id' => null, 'outlet_id' => null, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Vitamin & Suplemen', 'slug' => 'vitamin-suplemen', 'description' => 'Vitamin dan suplemen kesehatan', 'parent_id' => null, 'outlet_id' => null, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Perawatan Diri', 'slug' => 'perawatan-diri', 'description' => 'Perawatan tubuh dan kebersihan', 'parent_id' => null, 'outlet_id' => null, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    private function seedUnits($now): void
    {
        DB::table('units')->insert([
            ['name' => 'Tablet', 'code' => 'TAB', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kapsul', 'code' => 'CAP', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Strip', 'code' => 'STRIP', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Box', 'code' => 'BOX', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Botol', 'code' => 'BOTOL', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Tube', 'code' => 'TUBE', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Sachet', 'code' => 'SACHET', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Pcs', 'code' => 'PCS', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Ml', 'code' => 'ML', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    private function seedProviders($now): void
    {
        DB::table('providers')->insert([
            ['name' => 'Payment Gateway Demo', 'type' => 'payment', 'api_format' => 'rest-redirect', 'base_url' => 'https://gateway.example.invalid/v1', 'api_key_encrypted' => null, 'api_secret_encrypted' => null, 'merchant_id' => null, 'client_id' => null, 'extra_headers' => null, 'extra_config' => null, 'is_active' => false, 'is_default' => false, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'WhatsApp Gateway Demo', 'type' => 'notification', 'api_format' => 'rest-api', 'base_url' => 'https://api.whatsapp.com', 'api_key_encrypted' => null, 'api_secret_encrypted' => null, 'merchant_id' => null, 'client_id' => null, 'extra_headers' => null, 'extra_config' => null, 'is_active' => false, 'is_default' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    private function seedPaymentMethods($now): void
    {
        DB::table('payment_methods')->insert([
            ['name' => 'Tunai', 'code' => 'CASH', 'provider_id' => null, 'type' => 'offline', 'active' => true, 'is_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'QRIS', 'code' => 'QRIS', 'provider_id' => 1, 'type' => 'online', 'active' => true, 'is_gateway' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Transfer Bank', 'code' => 'BANK_TRANSFER', 'provider_id' => 1, 'type' => 'online', 'active' => true, 'is_gateway' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'E-Wallet', 'code' => 'EWALLET', 'provider_id' => 1, 'type' => 'online', 'active' => true, 'is_gateway' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kartu Debit', 'code' => 'DEBIT', 'provider_id' => 1, 'type' => 'online', 'active' => true, 'is_gateway' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kredit', 'code' => 'CREDIT', 'provider_id' => null, 'type' => 'offline', 'active' => true, 'is_gateway' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    private function seedSystemSettings($now): void
    {
        $settings = [
            ['key' => 'app_name', 'value' => 'Pharma POS', 'outlet_id' => null],
            ['key' => 'store_address', 'value' => 'Jl. Kesehatan No. 10, Yogyakarta', 'outlet_id' => null],
            ['key' => 'store_phone', 'value' => '0274-555001', 'outlet_id' => null],
            ['key' => 'tax_percent', 'value' => '11', 'outlet_id' => null],
            ['key' => 'low_stock_threshold', 'value' => '10', 'outlet_id' => null],
            ['key' => 'currency', 'value' => 'IDR', 'outlet_id' => null],
            ['key' => 'timezone', 'value' => 'Asia/Jakarta', 'outlet_id' => null],
            ['key' => 'receipt_footer', 'value' => 'Terima kasih, semoga lekas sehat!', 'outlet_id' => null],
            ['key' => 'approval_threshold', 'value' => '5000000', 'outlet_id' => null],
            ['key' => 'pharmacy_expiry_thresholds', 'value' => '180,90,60,30,7', 'outlet_id' => null],
            ['key' => 'pharmacy_prescription_validity_days', 'value' => '0', 'outlet_id' => null],
        ];
        foreach ($settings as &$row) {
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
        }
        unset($row);
        DB::table('system_settings')->insert($settings);
    }

    private function seedUserOutlet($now): void
    {
        DB::table('user_outlet')->insert([
            ['user_id' => 1, 'outlet_id' => 1], ['user_id' => 1, 'outlet_id' => 2], ['user_id' => 1, 'outlet_id' => 3],
            ['user_id' => 2, 'outlet_id' => 1], ['user_id' => 3, 'outlet_id' => 1], ['user_id' => 3, 'outlet_id' => 2],
            ['user_id' => 4, 'outlet_id' => 1], ['user_id' => 4, 'outlet_id' => 2], ['user_id' => 4, 'outlet_id' => 3],
            ['user_id' => 5, 'outlet_id' => 1],
        ]);
    }
}
