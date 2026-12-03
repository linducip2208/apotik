<?php

namespace App\Filament\Resources\CmsArticles;

use App\Filament\Resources\CmsArticles\Pages\CreateCmsArticle;
use App\Filament\Resources\CmsArticles\Pages\EditCmsArticle;
use App\Filament\Resources\CmsArticles\Pages\ListCmsArticles;
use App\Filament\Resources\CmsArticles\Schemas\CmsArticleForm;
use App\Filament\Resources\CmsArticles\Tables\CmsArticlesTable;
use App\Filament\Resources\Concerns\AuthorizesByNavigation;
use App\Models\CmsArticle;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class CmsArticleResource extends Resource
{
    use AuthorizesByNavigation;

    protected static string|UnitEnum|null $navigationGroup = 'Website & Brand';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Artikel CMS';

    protected static ?string $label = 'Artikel CMS';

    protected static ?string $pluralLabel = 'Artikel CMS';

    protected static ?string $model = CmsArticle::class;

    protected static string|BackedEnum|null $navigationIcon = 'tabler-newspaper';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return CmsArticleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CmsArticlesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCmsArticles::route('/'),
            'create' => CreateCmsArticle::route('/create'),
            'edit' => EditCmsArticle::route('/{record}/edit'),
        ];
    }
}
