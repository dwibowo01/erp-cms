<?php

namespace App\Policies;

class VesselPolicy extends TenantRecordPolicy
{
    protected function resource(): string
    {
        return 'vessels';
    }
}
