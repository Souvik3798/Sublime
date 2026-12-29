<?php

namespace App\Filament\Resources\RefundResource\Pages;

use App\Filament\Concerns\CreatesPoints;
use App\Filament\Resources\RefundResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRefund extends CreateRecord
{
    use CreatesPoints;

    protected static string $resource = RefundResource::class;
}
