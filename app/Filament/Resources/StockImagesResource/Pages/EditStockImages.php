<?php

namespace App\Filament\Resources\StockImagesResource\Pages;

use App\Filament\Resources\StockImagesResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditStockImages extends EditRecord
{
    protected static string $resource = StockImagesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
