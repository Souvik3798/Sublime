<?php

namespace App\Filament\Resources\HotelCategoryResource\Pages;

use App\Filament\Resources\HotelCategoryResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateHotelCategory extends CreateRecord
{
    use \App\Filament\Concerns\CreatesSharedRecord;

    protected static string $resource = HotelCategoryResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
