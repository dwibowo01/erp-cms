<?php

namespace App\Filament\App\Resources\Vessels\Pages;

use App\Filament\App\Concerns\AssignsActiveTenant;
use App\Filament\App\Resources\Vessels\VesselResource;
use Filament\Resources\Pages\CreateRecord;

class CreateVessel extends CreateRecord
{
    use AssignsActiveTenant;

    protected static string $resource = VesselResource::class;
}
