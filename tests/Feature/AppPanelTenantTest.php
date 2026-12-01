<?php

use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantRoleService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->docking = Tenant::factory()->create(['name' => 'Docking', 'slug' => 'docking']);
    $this->site = Tenant::factory()->create(['name' => 'Site', 'slug' => 'site']);
    $this->other = Tenant::factory()->create(['name' => 'Other', 'slug' => 'other']);

    Role::findOrCreate('Supervisor', 'web');
    Role::findOrCreate('Member', 'web');

    $this->user = User::factory()->create();
    $service = app(TenantRoleService::class);
    $service->addMember($this->user, $this->docking, 'Supervisor');
    $service->addMember($this->user, $this->site, 'Member');
});

it('redirects guests to the app login', function () {
    $this->get('/app')->assertRedirect('/app/login');
});

it('renders the dashboard for each accessible tenant', function () {
    $this->actingAs($this->user)->get('/app/docking')->assertOk();
    $this->actingAs($this->user)->get('/app/site')->assertOk();
});

it('lists the user tenants for the tenant switcher', function () {
    $tenants = $this->user->getTenants(Filament::getPanel('app'));

    expect($tenants->pluck('slug')->sort()->values()->all())->toBe(['docking', 'site']);
});

it('forbids a tenant the user does not belong to', function () {
    $this->actingAs($this->user)->get('/app/other')->assertNotFound();
});

it('scopes the roles to the tenant in the url', function () {
    $this->actingAs($this->user)->get('/app/docking');
    expect($this->user->fresh()->getRoleNames()->all())->toBe(['Supervisor']);

    $this->actingAs($this->user->fresh())->get('/app/site');
    expect($this->user->fresh()->getRoleNames()->all())->toBe(['Member']);
});
