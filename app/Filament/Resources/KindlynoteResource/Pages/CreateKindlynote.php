<?php

namespace App\Filament\Resources\KindlynoteResource\Pages;

use App\Filament\Concerns\CreatesPoints;
use App\Filament\Resources\KindlynoteResource;
use Filament\Resources\Pages\CreateRecord;

class CreateKindlynote extends CreateRecord
{
    use CreatesPoints;

    protected static string $resource = KindlynoteResource::class;
}
