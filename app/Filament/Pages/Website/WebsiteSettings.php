<?php

namespace App\Filament\Pages\Website;

use App\Models\SystemSetting;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use UnitEnum;

class WebsiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'tabler-world';

    protected static string|UnitEnum|null $navigationGroup = 'Website & Brand';

    protected static ?int $navigationSort = 11;

    protected static ?string $title = 'Pengaturan Website';

    protected static ?string $navigationLabel = 'Pengaturan Website';

    protected string $view = 'filament.pages.website.website-settings';

    public bool $cms_enabled = true;

    public $site_description = '';

    public $default_og_image = '';

    public $footer_text = '';

    public $landing_hero_badge = '';

    public $landing_hero_title = '';

    public $landing_hero_subtitle = '';

    public $landing_tagline = '';

    public bool $landing_show_stats = true;

    public bool $landing_show_testimonials = true;

    public bool $landing_show_press = true;

    public bool $landing_show_faq = true;

    public bool $landing_show_pricing = true;

    public $landing_stat_1 = '5000';

    public $landing_stat_2 = '100';

    public $landing_stat_3 = '50';

    public $landing_stat_4 = '99';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('brand-manage');
    }

    public function mount(): void
    {
        $this->cms_enabled = SystemSetting::getBool('cms_enabled', true);
        $this->site_description = SystemSetting::getValue('site_description', '');
        $this->default_og_image = SystemSetting::getValue('default_og_image', '');
        $this->footer_text = SystemSetting::getValue('footer_text', '');
        $this->landing_hero_badge = SystemSetting::getValue('landing_hero_badge', 'POS Retail — Mudah • Cepat • Terpercaya');
        $this->landing_hero_title = SystemSetting::getValue('landing_hero_title', 'Kelola Toko Lebih Mudah,<br><span class="text-[#2563eb]">Lebih Cepat, Lebih Untung!</span>');
        $this->landing_hero_subtitle = SystemSetting::getValue(
            'landing_hero_subtitle',
            SystemSetting::getValue('hero_subheadline', 'Kelola produk, transaksi penjualan, inventori, pelanggan, dan laporan — semua dalam satu dashboard. Dukung multi-outlet, scan barcode, dan program loyalitas.')
        );
        $this->landing_tagline = SystemSetting::getValue('landing_tagline', 'Satu Sistem Semua Kebutuhan Retail Anda!');
        $this->landing_show_stats = SystemSetting::getBool('landing_show_stats', true);
        $this->landing_show_testimonials = SystemSetting::getBool('landing_show_testimonials', true);
        $this->landing_show_press = SystemSetting::getBool('landing_show_press', true);
        $this->landing_show_faq = SystemSetting::getBool('landing_show_faq', true);
        $this->landing_show_pricing = SystemSetting::getBool('landing_show_pricing', true);
        $this->landing_stat_1 = SystemSetting::getValue('landing_stat_1', '5000');
        $this->landing_stat_2 = SystemSetting::getValue('landing_stat_2', '100');
        $this->landing_stat_3 = SystemSetting::getValue('landing_stat_3', '50');
        $this->landing_stat_4 = SystemSetting::getValue('landing_stat_4', '99');
    }

    public function save(): void
    {
        $this->validate([
            'site_description' => 'nullable|string|max:300',
            'default_og_image' => 'nullable|string|max:255',
            'footer_text' => 'nullable|string|max:500',
            'landing_hero_badge' => 'nullable|string|max:200',
            'landing_hero_title' => 'nullable|string|max:500',
            'landing_hero_subtitle' => 'nullable|string|max:500',
            'landing_tagline' => 'nullable|string|max:200',
            'landing_stat_1' => 'nullable|integer|min:0|max:1000000000',
            'landing_stat_2' => 'nullable|integer|min:0|max:1000000000',
            'landing_stat_3' => 'nullable|integer|min:0|max:1000000000',
            'landing_stat_4' => 'nullable|integer|min:0|max:100',
        ]);

        SystemSetting::setValue('cms_enabled', $this->cms_enabled ? '1' : '0');
        SystemSetting::setValue('site_description', (string) $this->site_description);
        SystemSetting::setValue('default_og_image', (string) $this->default_og_image);
        SystemSetting::setValue('footer_text', (string) $this->footer_text);
        SystemSetting::setValue('landing_hero_badge', (string) $this->landing_hero_badge);
        // Judul hero disisipkan mentah di view — bersihkan ke inline aman.
        SystemSetting::setValue('landing_hero_title', \App\Support\HtmlSanitizer::cleanInline($this->landing_hero_title));
        SystemSetting::setValue('landing_hero_subtitle', (string) $this->landing_hero_subtitle);
        SystemSetting::setValue('landing_tagline', (string) $this->landing_tagline);
        foreach (['landing_show_stats', 'landing_show_testimonials', 'landing_show_press', 'landing_show_faq', 'landing_show_pricing'] as $toggle) {
            SystemSetting::setValue($toggle, $this->{$toggle} ? '1' : '0');
        }
        foreach (['landing_stat_1', 'landing_stat_2', 'landing_stat_3', 'landing_stat_4'] as $stat) {
            SystemSetting::setValue($stat, (string) max(0, (int) $this->{$stat}));
        }

        Notification::make()->title('Pengaturan website disimpan!')->success()->send();
    }
}
