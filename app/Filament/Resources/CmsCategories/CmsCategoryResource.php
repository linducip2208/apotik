<?php

namespace App\Filament\Resources\CmsCategories;

use App\Filament\Resources\CmsCategories\Pages\CreateCmsCategory;
use App\Filament\Resources\CmsCategories\Pages\EditCmsCategory;
use App\Filament\Resources\CmsCategories\Pages\ListCmsCategories;
use App\Filament\Resources\CmsCategories\Schemas\CmsCategoryForm;
use App\Filament\Resources\CmsCategories\Tables\CmsCategoriesTable;
use App\Filament\Resources\Concerns\AuthorizesByNavigation;
use App\Models\CmsCategory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class CmsCategoryResource extends Resource
{
    use AuthorizesByNavigation;

    protected static string|UnitEnum|null $navigationGroup = 'Website & Brand';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Kategori Artikel';

    protected static ?string $label = 'Kategori Artikel';

    protected static ?string $pluralLabel = 'Kategori Artikel';

    protected static ?string $model = CmsCategory::class;

    protected static string|BackedEnum|null $navigationIcon = 'tabler-tag';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return CmsCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CmsCategoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCmsCategories::route('/'),
            'create' => CreateCmsCategory::route('/create'),
            'edit' => EditCmsCategory::route('/{record}/edit'),
        ];
    }
}
