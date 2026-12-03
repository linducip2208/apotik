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
    }

    public function save(): void
    {
        $this->validate([
            'site_description' => 'nullable|string|max:300',
            'default_og_image' => 'nullable|string|max:255',
            'footer_text' => 'nullable|string|max:500',
        ]);

        SystemSetting::setValue('cms_enabled', $this->cms_enabled ? '1' : '0');
        SystemSetting::setValue('site_description', (string) $this->site_description);
        SystemSetting::setValue('default_og_image', (string) $this->default_og_image);
        SystemSetting::setValue('footer_text', (string) $this->footer_text);

        Notification::make()->title('Pengaturan website disimpan!')->success()->send();
    }
}
