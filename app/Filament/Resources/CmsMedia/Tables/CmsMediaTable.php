<?php

namespace App\Filament\Resources\CmsMedia\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CmsMediaTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('path')
                    ->label('Pratinjau')
                    ->disk('public')
                    ->square(),
                TextColumn::make('filename')
                    ->label('Nama File')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('folder')
                    ->label('Folder')
                    ->searchable(),
                TextColumn::make('mime')
                    ->label('MIME'),
                TextColumn::make('size')
                    ->label('Ukuran')
                    ->formatStateUsing(fn ($state) => number_format((int) $state / 1024, 1).' KB')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Diunggah')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
