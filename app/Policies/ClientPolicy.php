<?php

namespace App\Policies;

class ClientPolicy extends TenantRecordPolicy
{
    protected function resource(): string
    {
        return 'clients';
    }
}
