<?php

namespace App\Services\Cms;

use App\Models\CmsArticle;
use App\Models\CmsFaq;
use App\Models\CmsFeature;
use App\Models\CmsPage;
use App\Models\CmsSetting;
use App\Models\CmsTestimonial;

class CmsContentService
{
    /** Pilihan ikon yang didukung tampilan landing. */
    public const FEATURE_ICONS = [
        'package' => 'Batch / paket',
        'shield-check' => 'Perlindungan / kepatuhan',
        'file-description' => 'Resep / dokumen',
        'clipboard-list' => 'Racikan / daftar',
        'clipboard-check' => 'Verifikasi / checklist',
        'truck' => 'Pengadaan / pengiriman',
        'chart-bar' => 'Laporan / grafik',
        'trending-up' => 'Pertumbuhan / laba',
        'building-store' => 'Apotek / outlet',
        'users' => 'Tim / pengguna',
        'receipt' => 'POS / pembayaran',
        'database' => 'Persediaan / data',
        'clock' => 'Kedaluwarsa / waktu',
        'heart' => 'Kepedulian pasien',
        'book' => 'Panduan / edukasi',
        'lock' => 'Keamanan / izin',
        'report' => 'Laporan detail',
        'calendar' => 'Jadwal / masa berlaku',
    ];

    public const DEFAULT_SETTINGS = [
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

    /** @return array<string, string> */
    public function settings(): array
    {
        try {
            $stored = CmsSetting::allKeyed();
        } catch (\Throwable $e) {
            $stored = [];
        }

        $merged = array_merge(self::DEFAULT_SETTINGS, $stored);
        foreach ($merged as $key => $value) {
            if ($value === null || $value === '') {
                $merged[$key] = self::DEFAULT_SETTINGS[$key] ?? '';
            }
        }

        return $merged;
    }

    /** @return array<string, mixed> */
    public function landingPayload(): array
    {
        $articles = collect();
        $pages = collect();
        $features = collect();
        $testimonials = collect();
        $faqs = collect();

        try {
            $features = CmsFeature::active()->get();
            $testimonials = CmsTestimonial::active()->get();
            $faqs = CmsFaq::active()->get();
            $articles = CmsArticle::published()->with('category')->latest('published_at')->limit(3)->get();
            $pages = CmsPage::published()->ordered()->get(['title', 'slug']);
        } catch (\Throwable $e) {
            // Halaman publik tetap tampil dengan setting default bila tabel CMS belum siap.
        }

        return [
            'settings' => $this->settings(),
            'features' => $features,
            'testimonials' => $testimonials,
            'faqs' => $faqs,
            'latestArticles' => $articles,
            'publishedPages' => $pages,
        ];
    }

    /** URL CTA yang aman untuk pengguna yang sudah login. */
    public static function resolveCtaUrl(?string $url): string
    {
        $url = trim((string) ($url ?: '/login'));
        $path = parse_url($url, PHP_URL_PATH) ?: $url;

        if (auth()->check() && in_array($path, ['/login', '/', '/register'], true)) {
            return '/app/pharmacy';
        }

        return $url;
    }
}
