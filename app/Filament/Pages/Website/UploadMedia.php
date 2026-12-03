<?php

namespace App\Filament\Pages\Website;

use App\Services\MediaService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Features\SupportFileUploads\WithFileUploads;
use UnitEnum;

class UploadMedia extends Page
{
    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = 'tabler-cloud-upload';

    protected static string|UnitEnum|null $navigationGroup = 'Website & Brand';

    protected static ?int $navigationSort = 7;

    protected static ?string $title = 'Unggah Media';

    protected static ?string $navigationLabel = 'Unggah Media';

    protected string $view = 'filament.pages.website.upload-media';

    public $file = null;

    public $folder = 'umum';

    public $alt = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('create-website');
    }

    public function save(): void
    {
        $this->validate([
            'file' => 'required|file|max:5120',
            'folder' => 'required|string|max:50|regex:/^[a-z0-9\-_]+$/i',
            'alt' => 'nullable|string|max:255',
        ]);

        $media = MediaService::store($this->file, $this->folder, auth()->id(), $this->alt ?: null);

        $this->reset(['file', 'alt']);

        Notification::make()
            ->title('Media diunggah: '.$media->path)
            ->success()
            ->send();
    }
}
