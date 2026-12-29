<?php

namespace App\Filament\Resources\TermsandconditionsResource\Pages;

use App\Filament\Concerns\CreatesPoints;
use App\Filament\Resources\TermsandconditionsResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTermsandconditions extends CreateRecord
{
    use CreatesPoints;

    protected static string $resource = TermsandconditionsResource::class;
}
