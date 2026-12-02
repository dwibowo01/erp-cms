<?php

namespace App\Filament\App\Concerns;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

/**
 * For Filament CreateRecord pages: ownership always comes from the active tenant,
 * never from form input (tenant_id is not mass assignable).
 */
trait AssignsActiveTenant
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $record = new ($this->getModel())($data);
        $record->setAttribute('tenant_id', Filament::getTenant()->getKey());
        $record->save();

        return $record;
    }
}
