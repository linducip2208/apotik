<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cms_revisions')) {
            Schema::create('cms_revisions', function (Blueprint $table) {
                $table->id();
                $table->string('revisionable_type');
                $table->unsignedBigInteger('revisionable_id');
                $table->string('action')->default('update');
                $table->longText('payload')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['revisionable_type', 'revisionable_id'], 'cms_revisions_subject_idx');
            });
        }

        if (! Schema::hasTable('cms_campaigns')) {
            Schema::create('cms_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('slug')->unique();
                $table->string('subtitle')->nullable();
                $table->longText('content')->nullable();
                $table->string('image')->nullable();
                $table->string('cta_label')->nullable();
                $table->string('cta_url')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('cms_leads')) {
            Schema::create('cms_leads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campaign_id')->nullable()->constrained('cms_campaigns')->nullOnDelete();
                $table->foreignId('outlet_id')->nullable()->constrained('outlets')->nullOnDelete();
                $table->string('name');
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->string('subject')->nullable();
                $table->text('message')->nullable();
                $table->string('source')->default('contact');
                $table->string('status')->default('new');
                $table->text('admin_notes')->nullable();
                $table->timestamps();
                $table->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasTable('pos_shifts')) {
            Schema::create('pos_shifts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('opened_at');
                $table->decimal('opening_cash', 15, 2)->default(0);
                $table->timestamp('closed_at')->nullable();
                $table->decimal('closing_cash', 15, 2)->nullable();
                $table->decimal('expected_cash', 15, 2)->nullable();
                $table->decimal('difference', 15, 2)->nullable();
                $table->string('status')->default('open');
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['outlet_id', 'user_id', 'status']);
            });
        }

        if (! Schema::hasTable('pos_held_carts')) {
            Schema::create('pos_held_carts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('label')->nullable();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->foreignId('prescription_id')->nullable()->constrained('prescriptions')->nullOnDelete();
                $table->longText('payload');
                $table->timestamps();
                $table->index(['outlet_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('pharmacy_stock_opnames')) {
            Schema::create('pharmacy_stock_opnames', function (Blueprint $table) {
                $table->id();
                $table->string('opname_number')->unique();
                $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status')->default('draft');
                $table->text('notes')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('pharmacy_stock_opname_items')) {
            Schema::create('pharmacy_stock_opname_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('opname_id')->constrained('pharmacy_stock_opnames')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('batch_id')->nullable()->constrained('product_batches')->nullOnDelete();
                $table->decimal('system_qty', 15, 3)->default(0);
                $table->decimal('actual_qty', 15, 3)->nullable();
                $table->decimal('difference', 15, 3)->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('outlets', function (Blueprint $table) {
            if (! Schema::hasColumn('outlets', 'slug')) {
                $table->string('slug')->nullable()->index();
            }
            if (! Schema::hasColumn('outlets', 'description')) {
                $table->text('description')->nullable();
            }
            if (! Schema::hasColumn('outlets', 'opening_hours')) {
                $table->string('opening_hours')->nullable();
            }
            if (! Schema::hasColumn('outlets', 'map_url')) {
                $table->string('map_url')->nullable();
            }
            if (! Schema::hasColumn('outlets', 'image')) {
                $table->string('image')->nullable();
            }
        });

        if (Schema::hasTable('outlets')) {
            $used = [];
            foreach (DB::table('outlets')->orderBy('id')->get(['id', 'name', 'code', 'slug']) as $outlet) {
                $base = $outlet->slug ?: (\Illuminate\Support\Str::slug((string) ($outlet->name ?: $outlet->code)) ?: 'outlet');
                $slug = $base;
                $i = 2;
                while (isset($used[$slug])) {
                    $slug = $base.'-'.$i++;
                }
                $used[$slug] = true;
                if ($outlet->slug !== $slug) {
                    DB::table('outlets')->where('id', $outlet->id)->update(['slug' => $slug]);
                }
            }
        }

        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'patient_code')) {
                $table->string('patient_code')->nullable();
            }
            if (! Schema::hasColumn('customers', 'gender')) {
                $table->string('gender')->nullable();
            }
            if (! Schema::hasColumn('customers', 'allergies')) {
                $table->text('allergies')->nullable();
            }
            if (! Schema::hasColumn('customers', 'notes')) {
                $table->text('notes')->nullable();
            }
        });

        if (Schema::hasTable('cms_menus') && DB::table('cms_menus')->count() === 0) {
            $now = now();
            $headerId = DB::table('cms_menus')->insertGetId(['name' => 'Menu Utama', 'location' => 'header', 'created_at' => $now, 'updated_at' => $now]);
            $footerId = DB::table('cms_menus')->insertGetId(['name' => 'Menu Footer', 'location' => 'footer', 'created_at' => $now, 'updated_at' => $now]);
            $items = [
                [$headerId, 'Beranda', '/', 1],
                [$headerId, 'Fitur', '/#fitur', 2],
                [$headerId, 'Artikel', '/artikel', 3],
                [$headerId, 'FAQ', '/#faq', 4],
                [$footerId, 'Beranda', '/', 1],
                [$footerId, 'Artikel', '/artikel', 2],
                [$footerId, 'Kontak', '/#kontak', 3],
            ];
            foreach ($items as [$menuId, $label, $url, $order]) {
                DB::table('cms_menu_items')->insert([
                    'menu_id' => $menuId, 'parent_id' => null, 'label' => $label, 'url' => $url,
                    'target' => '_self', 'sort_order' => $order, 'is_active' => true,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_stock_opname_items');
        Schema::dropIfExists('pharmacy_stock_opnames');
        Schema::dropIfExists('pos_held_carts');
        Schema::dropIfExists('pos_shifts');
        Schema::dropIfExists('cms_leads');
        Schema::dropIfExists('cms_campaigns');
        Schema::dropIfExists('cms_revisions');
    }
};
