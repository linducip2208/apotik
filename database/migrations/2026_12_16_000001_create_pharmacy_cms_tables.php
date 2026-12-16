<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CMS konten publik Pharma POS: pengaturan landing, fitur, testimoni, FAQ.
 * Artikel/halaman/kategori memakai tabel CMS yang sudah ada (cms_articles,
 * cms_pages, cms_categories) dan kini dikelola lagi khusus untuk apotek.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cms_settings')) {
            Schema::create('cms_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->longText('value')->nullable();
                $table->string('section')->default('landing');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('cms_features')) {
            Schema::create('cms_features', function (Blueprint $table) {
                $table->id();
                $table->string('icon')->default('shield-check');
                $table->string('title');
                $table->text('description');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index(['is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('cms_testimonials')) {
            Schema::create('cms_testimonials', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('role')->nullable();
                $table->text('quote');
                $table->unsignedTinyInteger('rating')->default(5);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index(['is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('cms_faqs')) {
            Schema::create('cms_faqs', function (Blueprint $table) {
                $table->id();
                $table->string('question');
                $table->text('answer');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index(['is_active', 'sort_order']);
            });
        }

        $this->seedDefaults();
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_faqs');
        Schema::dropIfExists('cms_testimonials');
        Schema::dropIfExists('cms_features');
        Schema::dropIfExists('cms_settings');
    }

    private function seedDefaults(): void
    {
        $now = now();

        if (DB::table('cms_settings')->count() === 0) {
            $settings = [
                'site_name' => 'Pharma POS',
                'site_tagline' => 'POS Apotik modern untuk operasional yang lebih tenang.',
                'meta_title' => 'Pharma POS - Aplikasi POS Apotik dengan Batch FEFO, Resep & Laporan',
                'meta_description' => 'Kelola apotek lebih aman dan cepat: stok batch FEFO, verifikasi resep apoteker, racikan, pembelian, retur, dan laporan keuangan dalam satu sistem.',
                'hero_badge' => 'POS Apotik • FEFO & Resep Digital',
                'hero_title' => 'Kelola apotek tanpa ribet.',
                'hero_subtitle' => 'POS farmasi dengan batch FEFO, resep terverifikasi, racikan, dan laporan keuangan dalam satu sistem.',
                'hero_primary_label' => 'Masuk ke POS Apotek',
                'hero_primary_url' => '/login',
                'hero_secondary_label' => 'Lihat Fitur',
                'hero_secondary_url' => '#fitur',
                'features_title' => 'Semua yang dibutuhkan apotek modern',
                'features_subtitle' => 'Dari penerimaan batch hingga laporan laba, dirancang untuk operasional apotek sehari-hari.',
                'workflow_title' => 'Alur kerja yang mengikuti standar apotek.',
                'workflow_subtitle' => 'Setiap langkah tercatat dan terhubung: batch, resep, racikan, hingga laporan.',
                'testimonials_title' => 'Dibangun untuk kenyamanan apoteker dan tim.',
                'testimonials_subtitle' => 'Catatan dari tim apotek yang ingin operasional lebih rapi dan aman.',
                'articles_title' => 'Wawasan & panduan apotek',
                'articles_subtitle' => 'Tips manajemen stok obat, pelayanan resep, dan operasional apotek.',
                'faq_title' => 'Pertanyaan yang sering diajukan',
                'faq_subtitle' => 'Belum menemukan jawaban? Hubungi tim kami melalui kontak di bawah.',
                'cta_title' => 'Siap membuat operasional apotek lebih rapi?',
                'cta_subtitle' => 'Mulai dari satu outlet hingga banyak cabang, semua tercatat dalam satu sistem.',
                'cta_primary_label' => 'Masuk ke POS Apotek',
                'cta_primary_url' => '/login',
                'footer_description' => 'Aplikasi apotek untuk stok batch FEFO, resep, racikan, dan keuangan yang transparan.',
                'contact_email' => 'halo@pharmapos.id',
                'contact_phone' => '0274-555001',
                'contact_whatsapp' => '6281296052010',
                'contact_address' => 'Jl. Kesehatan No. 10, Yogyakarta',
                'social_instagram' => '',
                'social_facebook' => '',
            ];
            $rows = [];
            foreach ($settings as $key => $value) {
                $rows[] = ['key' => $key, 'value' => $value, 'section' => 'landing', 'created_at' => $now, 'updated_at' => $now];
            }
            DB::table('cms_settings')->insert($rows);
        }

        if (DB::table('cms_features')->count() === 0) {
            $features = [
                ['package', 'Batch & FEFO', 'Stok obat per batch dan lot dengan alokasi FEFO otomatis, karantina, recall, dan penyesuaian stok.'],
                ['file-description', 'Resep Digital', 'Verifikasi resep oleh apoteker, penyerahan parsial, refill, dan dokumen resep privat.'],
                ['clipboard-list', 'Racikan & Compounding', 'Buat racikan, verifikasi, dan serahkan dengan konsumsi bahan FEFO yang tercatat sekali.'],
                ['truck', 'Pengadaan & Penerimaan', 'Purchase order, permintaan pembelian, penerimaan barang berbatch, dan retur supplier.'],
                ['chart-bar', 'Keuangan & Laporan', 'HPP batch, laba kotor dan bersih, valuasi stok, break-even, serta ekspor PDF dan Excel.'],
                ['building-store', 'Multi-Outlet', 'Kelola banyak outlet dengan transfer stok batch dan isolasi akses pengguna per cabang.'],
            ];
            $rows = [];
            foreach ($features as $i => [$icon, $title, $description]) {
                $rows[] = [
                    'icon' => $icon,
                    'title' => $title,
                    'description' => $description,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('cms_features')->insert($rows);
        }

        if (DB::table('cms_testimonials')->count() === 0) {
            $testimonials = [
                ['Apt. Ratna Puspita', 'Apoteker Penanggung Jawab', 'Alokasi FEFO dan peringatan kedaluwarsa membuat pengecekan stok harian jauh lebih tenang.', 5],
                ['Dimas Prasetyo', 'Pemilik Apotek', 'Laporan HPP batch dan laba per outlet membantu saya melihat kondisi apotek tanpa hitung manual.', 5],
                ['Apt. Sinta Maharani', 'Apoteker & Pengelola Racikan', 'Verifikasi resep dan racikan tercatat rapi, sehingga penyerahan obat lebih terkontrol.', 5],
            ];
            $rows = [];
            foreach ($testimonials as $i => [$name, $role, $quote, $rating]) {
                $rows[] = [
                    'name' => $name,
                    'role' => $role,
                    'quote' => $quote,
                    'rating' => $rating,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('cms_testimonials')->insert($rows);
        }

        if (DB::table('cms_faqs')->count() === 0) {
            $faqs = [
                ['Apakah mendukung stok obat per batch dan FEFO?', 'Ya. Setiap obat dapat dikelola per batch/lot dengan tanggal kedaluwarsa, alokasi FEFO saat penjualan, karantina, recall, dan penyesuaian stok.'],
                ['Bagaimana alur resep dokter?', 'Resep dibuat, diverifikasi atau ditolak oleh apoteker, lalu diserahkan secara penuh atau parsial saat checkout. Dokumen resep disimpan privat dan hanya dapat diunduh oleh pengguna berizin.'],
                ['Apakah bisa digunakan untuk beberapa cabang?', 'Bisa. Sistem mendukung banyak outlet dengan pengguna terbatas per outlet, transfer stok batch antar outlet, dan laporan perbandingan cabang.'],
                ['Apakah laporan keuangan memakai HPP batch?', 'Ya. HPP dihitung dari batch yang benar-benar teralokasi saat penjualan, termasuk dampak retur dan penyesuaian stok.'],
                ['Format ekspor laporan apa saja yang tersedia?', 'Laporan keuangan, kedaluwarsa, persediaan, obat terkontrol, dan perbandingan cabang dapat diekspor ke PDF dan Excel.'],
            ];
            $rows = [];
            foreach ($faqs as $i => [$question, $answer]) {
                $rows[] = [
                    'question' => $question,
                    'answer' => $answer,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('cms_faqs')->insert($rows);
        }

        if (Schema::hasTable('cms_categories') && DB::table('cms_categories')->count() === 0) {
            DB::table('cms_categories')->insert([
                ['name' => 'Manajemen Stok', 'slug' => 'manajemen-stok', 'description' => 'Pengelolaan batch, kedaluwarsa, dan persediaan apotek.', 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Layanan Resep', 'slug' => 'layanan-resep', 'description' => 'Resep, racikan, dan pelayanan pasien.', 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (Schema::hasTable('cms_articles') && DB::table('cms_articles')->count() === 0) {
            $catStock = DB::table('cms_categories')->where('slug', 'manajemen-stok')->value('id');
            $catRx = DB::table('cms_categories')->where('slug', 'layanan-resep')->value('id');
            DB::table('cms_articles')->insert([
                [
                    'category_id' => $catStock,
                    'title' => 'Cara Menjaga Stok Obat Tetap Sesuai Prinsip FEFO',
                    'slug' => 'cara-menjaga-stok-obat-tetap-sesuai-prinsip-fefo',
                    'excerpt' => 'First Expired First Out membantu apotek mengurangi obat kedaluwarsa dan menjaga mutu layanan.',
                    'content' => '<p>Prinsip FEFO (First Expired First Out) memastikan obat dengan tanggal kedaluwarsa terdekat diserahkan lebih dulu. Dengan pencatatan batch yang rapi, apotek dapat mengurangi kerugian akibat obat kedaluwarsa sekaligus menjaga keamanan pasien.</p><p>Mulai dari penerimaan barang menggunakan nomor batch dan tanggal kedaluwarsa, lalu lakukan pemeriksaan berkala terhadap batch yang mendekati kedaluwarsa. Sistem POS Apotik membantu mengalokasikan batch secara otomatis saat penjualan dan menandai batch yang perlu dikarantina.</p><h2>Langkah praktis di apotek</h2><ul><li>Catat batch dan kedaluwarsa setiap penerimaan obat.</li><li>Terapkan peringatan dini untuk batch yang mendekati kedaluwarsa.</li><li>Pisahkan obat rusak atau ditarik dari stok layak jual.</li><li>Tinjau laporan stok lambat bergerak secara berkala.</li></ul>',
                    'cover' => null,
                    'status' => 'published',
                    'published_at' => $now,
                    'seo_title' => 'Prinsip FEFO untuk Stok Obat Apotek',
                    'seo_description' => 'Panduan singkat menjaga stok obat apotek dengan prinsip FEFO dan pencatatan batch.',
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'category_id' => $catRx,
                    'title' => 'Alur Verifikasi Resep dan Racikan yang Aman di Apotek',
                    'slug' => 'alur-verifikasi-resep-dan-racikan-yang-aman-di-apotek',
                    'excerpt' => 'Pemisahan peran kasir dan apoteker membuat penyerahan obat lebih terkontrol.',
                    'content' => '<p>Verifikasi resep oleh apoteker merupakan kontrol penting sebelum obat diserahkan kepada pasien. Dengan pemisahan peran, kasir dapat melayani transaksi tanpa mengabaikan pemeriksaan klinis yang menjadi tanggung jawab apoteker.</p><p>Untuk racikan, setiap bahan yang dikonsumsi perlu dicatat terhadap batch yang sesuai. Proses verifikasi dan penyerahan yang idempoten mencegah stok bahan berkurang dua kali ketika terjadi klik ganda atau percobaan ulang.</p><h2>Peran yang perlu dipisahkan</h2><ul><li>Kasir membuat transaksi dan menghubungkan resep terverifikasi.</li><li>Apoteker memverifikasi resep serta racikan.</li><li>Penyerahan parsial dapat dilakukan tanpa kehilangan sisa resep.</li></ul>',
                    'cover' => null,
                    'status' => 'published',
                    'published_at' => $now,
                    'seo_title' => 'Alur Verifikasi Resep dan Racikan Apotek',
                    'seo_description' => 'Mengatur peran apoteker dan kasir dalam verifikasi resep serta penyerahan racikan.',
                    'sort_order' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }

        if (Schema::hasTable('cms_pages') && DB::table('cms_pages')->count() === 0) {
            DB::table('cms_pages')->insert([
                [
                    'title' => 'Tentang Pharma POS',
                    'slug' => 'tentang-pharma-pos',
                    'excerpt' => 'Aplikasi apotek yang menghubungkan stok batch, resep, racikan, dan laporan keuangan.',
                    'content' => '<p>Pharma POS adalah aplikasi operasional apotek yang membantu tim mengelola stok batch FEFO, resep digital, racikan, pengadaan, retur, dan laporan keuangan dalam satu sistem.</p><p>Dibangun untuk apotek dengan satu outlet maupun banyak cabang, dengan akses pengguna yang dapat dibatasi per outlet dan per peran.</p>',
                    'status' => 'published',
                    'published_at' => $now,
                    'seo_title' => 'Tentang Pharma POS',
                    'seo_description' => 'Aplikasi POS apotek dengan batch FEFO, resep, racikan, dan laporan keuangan.',
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'title' => 'Kebijakan Privasi',
                    'slug' => 'kebijakan-privasi',
                    'excerpt' => 'Komitmen penanganan data pasien, resep, dan operasional apotek.',
                    'content' => '<p>Kami menghargai privasi data pasien dan operasional apotek. Data yang dimasukkan ke sistem digunakan untuk mendukung pelayanan resep, pencatatan stok, dan pelaporan internal apotek.</p><p>Dokumen resep disimpan secara privat dan hanya dapat diakses oleh pengguna berizin pada outlet yang sesuai.</p>',
                    'status' => 'published',
                    'published_at' => $now,
                    'seo_title' => 'Kebijakan Privasi Pharma POS',
                    'seo_description' => 'Komitmen privasi data pasien dan operasional apotek pada Pharma POS.',
                    'sort_order' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }
};
