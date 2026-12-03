<?php

namespace App\Filament\Resources\CmsArticles\Pages;

use App\Filament\Resources\CmsArticles\CmsArticleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCmsArticle extends EditRecord
{
    protected static string $resource = CmsArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
