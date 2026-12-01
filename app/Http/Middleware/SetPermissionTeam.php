<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class SetPermissionTeam
{
    /**
     * Synchronize the current Filament tenant with the current Spatie team.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Filament::getTenant();

        if ($tenant) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());
            $request->user()?->unsetRelation('roles')->unsetRelation('permissions');
        }

        return $next($request);
    }
}
