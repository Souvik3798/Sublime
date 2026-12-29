<?php

namespace App\Filament\Resources\CustomPackageResource\Pages;

use App\Filament\Resources\CustomPackageResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateCustomPackage extends CreateRecord
{
    protected static string $resource = CustomPackageResource::class;

    protected function getRedirectUrl() : string {
        return $this->getResource()::getUrl('index');
    }

    // The create button is on the form's last step.
    protected function getFormActions(): array
    {
        return [$this->getCancelFormAction()];
    }
}
