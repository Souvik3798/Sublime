<?php

namespace App\Filament\Agency\Resources\StaffResource\Pages;

use App\Filament\Agency\Resources\StaffResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStaff extends CreateRecord
{
    protected static string $resource = StaffResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return ['agency_id' => auth()->id(), 'is_admin' => false] + $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
