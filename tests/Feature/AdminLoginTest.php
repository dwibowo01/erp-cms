<?php

use App\Models\Tenant;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

it('renders the admin login page', function () {
    $this->get('/admin/login')->assertOk();
});

it('redirects guests from the admin panel to login', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('logs in a Super Admin', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['password' => 'password']);

    app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
    $user->assignRole(Role::findOrCreate('Super Admin', 'web'));
    app(PermissionRegistrar::class)->setPermissionsTeamId(null);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
});

it('rejects wrong credentials', function () {
    $user = User::factory()->create();

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'wrong'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});

it('only lets Super Admin into the admin panel', function () {
    $tenant = Tenant::factory()->create();
    $registrar = app(PermissionRegistrar::class);
    $registrar->setPermissionsTeamId($tenant->id);

    $member = User::factory()->create();
    $member->assignRole(Role::findOrCreate('Member', 'web'));

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(Role::findOrCreate('Super Admin', 'web'));
    $registrar->setPermissionsTeamId(null);

    $this->actingAs($member)->get('/admin')->assertForbidden();
    $this->actingAs($superAdmin)->get('/admin')->assertOk();
});
