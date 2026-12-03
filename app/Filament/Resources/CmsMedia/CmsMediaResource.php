<?php

namespace App\Filament\Resources\CmsMedia;

use App\Filament\Resources\CmsMedia\Pages\EditCmsMedia;
use App\Filament\Resources\CmsMedia\Pages\ListCmsMedia;
use App\Filament\Resources\CmsMedia\Schemas\CmsMediaForm;
use App\Filament\Resources\CmsMedia\Tables\CmsMediaTable;
use App\Filament\Resources\Concerns\AuthorizesByNavigation;
use App\Models\CmsMedia as CmsMediaModel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class CmsMediaResource extends Resource
{
    use AuthorizesByNavigation;

    protected static string|UnitEnum|null $navigationGroup = 'Website & Brand';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Pustaka Media';

    protected static ?string $label = 'Media';

    protected static ?string $pluralLabel = 'Pustaka Media';

    protected static ?string $model = CmsMediaModel::class;

    protected static string|BackedEnum|null $navigationIcon = 'tabler-photo-scan';

    protected static ?string $recordTitleAttribute = 'filename';

    public static function form(Schema $schema): Schema
    {
        return CmsMediaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CmsMediaTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCmsMedia::route('/'),
            'edit' => EditCmsMedia::route('/{record}/edit'),
        ];
    }
}
