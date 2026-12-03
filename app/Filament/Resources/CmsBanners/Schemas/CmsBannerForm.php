<?php

namespace App\Filament\Resources\CmsBanners\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CmsBannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Judul')
                    ->required()
                    ->maxLength(255),
                TextInput::make('subtitle')
                    ->label('Subjudul')
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('image')
                    ->label('Gambar (path media, mis. cms/umum/promo.jpg)')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('link_url')
                    ->label('URL Tujuan (opsional)')
                    ->url()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Select::make('position')
                    ->label('Posisi')
                    ->options([
                        'hero' => 'Hero',
                        'sidebar' => 'Sidebar',
                        'promo' => 'Promo',
                        'popup' => 'Popup',
                    ])
                    ->default('hero')
                    ->required(),
                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->default(0),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
                DateTimePicker::make('starts_at')
                    ->label('Mulai Tayang'),
                DateTimePicker::make('ends_at')
                    ->label('Selesai Tayang'),
            ]);
    }
}
