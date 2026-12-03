<?php

namespace App\Filament\Resources\CmsMenus;

use App\Filament\Resources\CmsMenus\Pages\CreateCmsMenu;
use App\Filament\Resources\CmsMenus\Pages\EditCmsMenu;
use App\Filament\Resources\CmsMenus\Pages\ListCmsMenus;
use App\Filament\Resources\CmsMenus\RelationManagers\CmsMenuItemsRelationManager;
use App\Filament\Resources\CmsMenus\Schemas\CmsMenuForm;
use App\Filament\Resources\CmsMenus\Tables\CmsMenusTable;
use App\Filament\Resources\Concerns\AuthorizesByNavigation;
use App\Models\CmsMenu;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class CmsMenuResource extends Resource
{
    use AuthorizesByNavigation;

    protected static string|UnitEnum|null $navigationGroup = 'Website & Brand';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Menu Navigasi';

    protected static ?string $label = 'Menu Navigasi';

    protected static ?string $pluralLabel = 'Menu Navigasi';

    protected static ?string $model = CmsMenu::class;

    protected static string|BackedEnum|null $navigationIcon = 'tabler-menu';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return CmsMenuForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CmsMenusTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            CmsMenuItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCmsMenus::route('/'),
            'create' => CreateCmsMenu::route('/create'),
            'edit' => EditCmsMenu::route('/{record}/edit'),
        ];
    }
}
