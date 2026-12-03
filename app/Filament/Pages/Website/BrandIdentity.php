<?php

namespace App\Filament\Pages\Website;

use App\Models\SystemSetting;
use App\Services\BrandService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\WithFileUploads;
use UnitEnum;

/**
 * Global brand identity (1 installation = 1 brand).
 * Ordinary outlet users cannot access (see canAccess).
 */
class BrandIdentity extends Page
{
    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = 'tabler-palette';

    protected static string|UnitEnum|null $navigationGroup = 'Website & Brand';

    protected static ?int $navigationSort = 10;

    protected static ?string $title = 'Identitas Brand';

    protected static ?string $navigationLabel = 'Identitas Brand';

    protected string $view = 'filament.pages.website.brand-identity';

    public $business_name = '';

    public $legal_name = '';

    public $primary_color = '#4F46E5';

    public $secondary_color = '#1D4ED8';

    public $accent_color = '#F59E0B';

    public $contact_email = '';

    public $phone = '';

    public $whatsapp = '';

    public $address = '';

    public $socials_text = '';

    public $logo = null;

    public $secondary_logo = null;

    public $favicon = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('brand-manage');
    }

    public function mount(): void
    {
        $this->business_name = (string) BrandService::get('business_name');
        $this->legal_name = (string) (BrandService::get('legal_name') ?? '');
        $this->primary_color = BrandService::color('primary_color');
        $this->secondary_color = BrandService::color('secondary_color');
        $this->accent_color = BrandService::color('accent_color');
        $this->contact_email = (string) (BrandService::get('contact_email') ?? '');
        $this->phone = (string) (BrandService::get('phone') ?? '');
        $this->whatsapp = (string) (BrandService::get('whatsapp') ?? '');
        $this->address = (string) (BrandService::get('address') ?? '');
        $this->socials_text = self::socialsToText(BrandService::get('socials'));
    }

    public function getMissingItemsProperty(): array
    {
        return BrandService::missingItems();
    }

    public function getLogoUrlProperty(): ?string
    {
        return BrandService::logoUrl();
    }

    public function save(): void
    {
        $this->validate([
            'business_name' => 'required|string|max:255',
            'legal_name' => 'nullable|string|max:255',
            'primary_color' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'secondary_color' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'accent_color' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'contact_email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'whatsapp' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,svg,webp|max:2048',
            'secondary_logo' => 'nullable|image|mimes:png,jpg,jpeg,svg,webp|max:2048',
            'favicon' => 'nullable|image|mimes:png,jpg,jpeg,svg,webp,ico|max:1024',
        ]);

        foreach (['logo' => 'primary_logo', 'secondary_logo' => 'secondary_logo', 'favicon' => 'favicon'] as $prop => $key) {
            if ($this->{$prop}) {
                $old = (string) (BrandService::get($key) ?? '');
                if ($old && Storage::disk('public')->exists($old)) {
                    Storage::disk('public')->delete($old);
                }
                $path = $this->{$prop}->store('settings', 'public');
                BrandService::set($key, $path);
            }
        }

        BrandService::set('business_name', $this->business_name);
        BrandService::set('legal_name', $this->legal_name);
        BrandService::set('primary_color', $this->primary_color);
        BrandService::set('secondary_color', $this->secondary_color);
        BrandService::set('accent_color', $this->accent_color);
        BrandService::set('contact_email', $this->contact_email);
        BrandService::set('phone', $this->phone);
        BrandService::set('whatsapp', preg_replace('/[^0-9]/', '', (string) $this->whatsapp));
        BrandService::set('address', $this->address);
        BrandService::set('socials', self::textToSocials($this->socials_text));

        // Keep legacy keys in sync (single source migration path).
        SystemSetting::setValue('app_name', (string) $this->business_name);
        SystemSetting::setValue('whatsapp_number', preg_replace('/[^0-9]/', '', (string) $this->whatsapp));

        Notification::make()->title('Identitas brand disimpan!')->success()->send();
    }

    /** @param mixed $socials */
    public static function socialsToText($socials): string
    {
        $list = is_string($socials) ? (json_decode($socials, true) ?: []) : (is_array($socials) ? $socials : []);
        $lines = [];
        foreach ($list as $item) {
            if (is_array($item) && ! empty($item['url'])) {
                $lines[] = ($item['label'] ?? 'Link').'|'.$item['url'];
            }
        }

        return implode("\n", $lines);
    }

    public static function textToSocials(?string $text): string
    {
        $out = [];
        foreach (preg_split('/\r?\n/', (string) $text) as $line) {
            $line = trim($line);
            if ($line === '' || ! str_contains($line, '|')) {
                continue;
            }
            [$label, $url] = explode('|', $line, 2);
            $url = trim($url);
            if ($url === '') {
                continue;
            }
            $out[] = ['label' => trim($label) ?: 'Link', 'url' => $url];
        }

        return json_encode(array_values($out), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
