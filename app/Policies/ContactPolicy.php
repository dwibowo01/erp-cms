<?php

namespace App\Policies;

class ContactPolicy extends TenantRecordPolicy
{
    protected function resource(): string
    {
        return 'contacts';
    }
}
