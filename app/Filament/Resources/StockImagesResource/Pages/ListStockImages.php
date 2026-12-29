<?php

namespace App\Filament\Resources\StockImagesResource\Pages;

use App\Filament\Resources\StockImagesResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListStockImages extends ListRecords
{
    protected static string $resource = StockImagesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
