<?php

namespace App\Filament\Resources\StockImagesResource\Pages;

use App\Filament\Resources\StockImagesResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateStockImages extends CreateRecord
{
    protected static string $resource = StockImagesResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
