<?php

namespace App\Filament\Resources\CmsMedia\Pages;

use App\Filament\Resources\CmsMedia\CmsMediaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCmsMedia extends EditRecord
{
    protected static string $resource = CmsMediaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
