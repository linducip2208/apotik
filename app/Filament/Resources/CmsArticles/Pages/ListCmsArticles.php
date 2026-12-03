<?php

namespace App\Filament\Resources\CmsArticles\Pages;

use App\Filament\Resources\CmsArticles\CmsArticleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCmsArticles extends ListRecords
{
    protected static string $resource = CmsArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
