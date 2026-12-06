<?php

namespace App\Filament\Resources\ReferenceStoreResource\Pages;

use App\Filament\Resources\ReferenceStoreResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditReferenceStore extends EditRecord
{
    protected static string $resource = ReferenceStoreResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
