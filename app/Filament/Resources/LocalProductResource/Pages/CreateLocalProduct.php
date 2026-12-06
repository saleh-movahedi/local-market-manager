<?php

namespace App\Filament\Resources\LocalProductResource\Pages;

use App\Filament\Resources\LocalProductResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateLocalProduct extends CreateRecord
{
    protected static string $resource = LocalProductResource::class;
}
