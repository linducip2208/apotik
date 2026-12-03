<?php

namespace App\Filament\Resources\CmsMedia\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CmsMediaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('alt')
                    ->label('Teks Alt')
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('folder')
                    ->label('Folder')
                    ->maxLength(50),
                TextInput::make('filename')
                    ->label('Nama File')
                    ->disabled(),
                TextInput::make('mime')
                    ->label('MIME')
                    ->disabled(),
                TextInput::make('size')
                    ->label('Ukuran (byte)')
                    ->disabled(),
            ]);
    }
}
