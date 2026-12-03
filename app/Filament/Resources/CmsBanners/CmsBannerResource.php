<?php

namespace App\Filament\Resources\CmsBanners;

use App\Filament\Resources\CmsBanners\Pages\CreateCmsBanner;
use App\Filament\Resources\CmsBanners\Pages\EditCmsBanner;
use App\Filament\Resources\CmsBanners\Pages\ListCmsBanners;
use App\Filament\Resources\CmsBanners\Schemas\CmsBannerForm;
use App\Filament\Resources\CmsBanners\Tables\CmsBannersTable;
use App\Filament\Resources\Concerns\AuthorizesByNavigation;
use App\Models\CmsBanner;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class CmsBannerResource extends Resource
{
    use AuthorizesByNavigation;

    protected static string|UnitEnum|null $navigationGroup = 'Website & Brand';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Banner';

    protected static ?string $label = 'Banner';

    protected static ?string $pluralLabel = 'Banner';

    protected static ?string $model = CmsBanner::class;

    protected static string|BackedEnum|null $navigationIcon = 'tabler-photo';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return CmsBannerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CmsBannersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCmsBanners::route('/'),
            'create' => CreateCmsBanner::route('/create'),
            'edit' => EditCmsBanner::route('/{record}/edit'),
        ];
    }
}
