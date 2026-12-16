<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cms_experiments')) {
            Schema::create('cms_experiments', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->string('name');
                $table->string('setting_key')->default('hero_title');
                $table->text('variant_a');
                $table->text('variant_b');
                $table->boolean('is_active')->default(true);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->unsignedBigInteger('impressions_a')->default(0);
                $table->unsignedBigInteger('impressions_b')->default(0);
                $table->unsignedBigInteger('clicks_a')->default(0);
                $table->unsignedBigInteger('clicks_b')->default(0);
                $table->timestamps();
                $table->index(['is_active', 'setting_key']);
            });
        }

        if (Schema::hasTable('permissions')) {
            $now = now();
            $permId = DB::table('permissions')->where('slug', 'approve-website')->value('id');
            if (! $permId) {
                $permId = DB::table('permissions')->insertGetId([
                    'name' => 'Setujui Konten Website',
                    'slug' => 'approve-website',
                    'group' => 'website',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $managerRoleId = DB::table('roles')->where('slug', 'manager')->value('id');
            if ($managerRoleId && Schema::hasTable('role_permission')) {
                $exists = DB::table('role_permission')
                    ->where('role_id', $managerRoleId)->where('permission_id', $permId)->exists();
                if (! $exists) {
                    DB::table('role_permission')->insert([
                        'role_id' => $managerRoleId,
                        'permission_id' => $permId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_experiments');
    }
};
