<?php

namespace App\Services\Cms;

use App\Models\CmsArticle;
use App\Models\CmsBanner;
use App\Models\CmsCampaign;
use App\Models\CmsExperiment;
use App\Models\CmsFaq;
use App\Models\CmsFeature;
use App\Models\CmsMenu;
use App\Models\CmsPage;
use App\Models\CmsSetting;
use App\Models\CmsTestimonial;
use App\Models\Outlet;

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
        'campaigns_title' => 'Program & layanan apotek',
        'campaigns_subtitle' => 'Ikuti program kesehatan dan layanan terbaru dari apotek kami.',
        'contact_title' => 'Ada pertanyaan untuk apotek kami?',
        'contact_subtitle' => 'Kirim pesan, tim apotek akan menghubungi Anda kembali.',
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
        $settings = $this->settings();
        $activeExperiment = null;
        $experimentVariant = null;
        try {
            $experiment = CmsExperiment::active('hero_title')->first();
            if ($experiment) {
                $cookieName = 'ab_'.$experiment->key;
                $cookie = request()->cookie($cookieName);
                $variant = in_array($cookie, ['a', 'b'], true) ? $cookie : (random_int(0, 1) === 1 ? 'b' : 'a');
                if (! in_array($cookie, ['a', 'b'], true)) {
                    \Illuminate\Support\Facades\Cookie::queue($cookieName, $variant, 60 * 24 * 30);
                }
                $settings['hero_title'] = $experiment->variantValue($variant);
                $experiment->increment($variant === 'b' ? 'impressions_b' : 'impressions_a');
                $activeExperiment = ['key' => $experiment->key, 'variant' => $variant];
                $experimentVariant = $variant;
            }
        } catch (\Throwable $e) {
        }

        $articles = collect();
        $pages = collect();
        $features = collect();
        $testimonials = collect();
        $faqs = collect();
        $announcements = collect();
        $landingBanners = collect();
        $campaigns = collect();
        $branches = collect();
        $headerMenu = collect();
        $footerMenu = collect();

        try {
            $features = CmsFeature::active()->get();
            $testimonials = CmsTestimonial::active()->get();
            $faqs = CmsFaq::active()->get();
            $articles = CmsArticle::published()->with('category')->latest('published_at')->limit(3)->get();
            $pages = CmsPage::published()->ordered()->get(['title', 'slug']);
            $announcements = CmsBanner::active()->where('position', 'announcement')->get();
            $landingBanners = CmsBanner::active()->where('position', 'landing')->get();
            $campaigns = CmsCampaign::active()->latest('id')->get();
            $branches = Outlet::where('active', true)->whereNotNull('slug')->orderBy('name')->get();
            $headerMenu = optional(CmsMenu::where('location', 'header')->first())->activeItems()->get() ?? collect();
            $footerMenu = optional(CmsMenu::where('location', 'footer')->first())->activeItems()->get() ?? collect();
        } catch (\Throwable $e) {
            // Halaman publik tetap tampil dengan setting default bila tabel CMS belum siap.
        }

        return [
            'settings' => $settings,
            'activeExperiment' => $activeExperiment,
            'experimentVariant' => $experimentVariant,
            'features' => $features,
            'testimonials' => $testimonials,
            'faqs' => $faqs,
            'latestArticles' => $articles,
            'publishedPages' => $pages,
            'announcements' => $announcements,
            'landingBanners' => $landingBanners,
            'campaigns' => $campaigns,
            'branches' => $branches,
            'headerMenu' => $headerMenu,
            'footerMenu' => $footerMenu,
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

    /** @return string[] */
    public function sitemapUrls(): array
    {
        $urls = [url('/'), url('/artikel')];
        try {
            foreach (CmsArticle::published()->pluck('slug') as $slug) {
                $urls[] = route('articles.show', $slug);
            }
            foreach (CmsPage::published()->pluck('slug') as $slug) {
                $urls[] = route('pages.show', $slug);
            }
            foreach (CmsCampaign::active()->pluck('slug') as $slug) {
                $urls[] = route('campaigns.show', $slug);
            }
            foreach (Outlet::where('active', true)->whereNotNull('slug')->pluck('slug') as $slug) {
                $urls[] = route('branches.show', $slug);
            }
        } catch (\Throwable $e) {
        }

        return array_values(array_unique($urls));
    }
}
