<?php

namespace App\Filament\Resources\CmsArticles\Pages;

use App\Filament\Resources\CmsArticles\CmsArticleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCmsArticle extends CreateRecord
{
    protected static string $resource = CmsArticleResource::class;
}
