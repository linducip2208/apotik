<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cms_articles')) {
            Schema::table('cms_articles', function (Blueprint $table) {
                if (! Schema::hasColumn('cms_articles', 'submitted_at')) {
                    $table->timestamp('submitted_at')->nullable();
                }
                if (! Schema::hasColumn('cms_articles', 'reviewed_by')) {
                    $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('cms_articles', 'reviewed_at')) {
                    $table->timestamp('reviewed_at')->nullable();
                }
                if (! Schema::hasColumn('cms_articles', 'review_note')) {
                    $table->text('review_note')->nullable();
                }
            });
        }

        if (Schema::hasTable('cms_pages')) {
            Schema::table('cms_pages', function (Blueprint $table) {
                if (! Schema::hasColumn('cms_pages', 'submitted_at')) {
                    $table->timestamp('submitted_at')->nullable();
                }
                if (! Schema::hasColumn('cms_pages', 'reviewed_by')) {
                    $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('cms_pages', 'reviewed_at')) {
                    $table->timestamp('reviewed_at')->nullable();
                }
                if (! Schema::hasColumn('cms_pages', 'review_note')) {
                    $table->text('review_note')->nullable();
                }
            });
        }

        if (Schema::hasTable('cms_media')) {
            Schema::table('cms_media', function (Blueprint $table) {
                if (! Schema::hasColumn('cms_media', 'webp_path')) {
                    $table->string('webp_path')->nullable();
                }
                if (! Schema::hasColumn('cms_media', 'thumb_path')) {
                    $table->string('thumb_path')->nullable();
                }
            });
        }

        if (! Schema::hasTable('cms_page_views')) {
            Schema::create('cms_page_views', function (Blueprint $table) {
                $table->id();
                $table->string('path')->index();
                $table->string('route_name')->nullable();
                $table->foreignId('article_id')->nullable()->constrained('cms_articles')->nullOnDelete();
                $table->foreignId('page_id')->nullable()->constrained('cms_pages')->nullOnDelete();
                $table->foreignId('campaign_id')->nullable()->constrained('cms_campaigns')->nullOnDelete();
                $table->foreignId('outlet_id')->nullable()->constrained('outlets')->nullOnDelete();
                $table->string('referrer', 500)->nullable();
                $table->timestamps();
                $table->index(['created_at', 'path']);
            });
        }

        if (! Schema::hasTable('patient_deposits')) {
            Schema::create('patient_deposits', function (Blueprint $table) {
                $table->id();
                $table->string('deposit_number')->unique();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('type')->default('topup');
                $table->decimal('amount', 15, 2);
                $table->decimal('balance_after', 15, 2)->default(0);
                $table->string('reference_number')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['customer_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_deposits');
        Schema::dropIfExists('cms_page_views');
    }
};
