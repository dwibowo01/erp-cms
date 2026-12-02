<?php

namespace App\Filament\App\Resources\Clients\Pages;

use App\Filament\App\Concerns\AssignsActiveTenant;
use App\Filament\App\Resources\Clients\ClientResource;
use Filament\Resources\Pages\CreateRecord;

class CreateClient extends CreateRecord
{
    use AssignsActiveTenant;

    protected static string $resource = ClientResource::class;
}
