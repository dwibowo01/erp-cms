<?php

use App\Filament\App\Resources\Clients\Pages\CreateClient;
use App\Filament\App\Resources\Clients\Pages\EditClient;
use App\Filament\App\Resources\Contacts\Pages\CreateContact;
use App\Filament\App\Resources\Vessels\Pages\CreateVessel;
use App\Models\Client;
use App\Models\Contact;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vessel;
use App\Services\TenantRoleService;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);

    $this->docking = Tenant::factory()->create(['name' => 'Docking', 'slug' => 'docking']);
    $this->site = Tenant::factory()->create(['name' => 'Site', 'slug' => 'site']);

    $service = app(TenantRoleService::class);

    $this->manager = User::factory()->create();
    $service->addMember($this->manager, $this->docking, 'Project Manager');
    $service->addMember($this->manager, $this->site, 'Member');

    $this->member = User::factory()->create();
    $service->addMember($this->member, $this->docking, 'Member');

    $this->superAdmin = User::factory()->create();
    $service->addMember($this->superAdmin, $this->docking, 'Super Admin');

    $this->actAs = function (User $user, Tenant $tenant) {
        $this->actingAs($user);
        Filament::setCurrentPanel('app');
        Filament::setTenant($tenant);
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());
    };
});

it('lists only the clients, vessels and contacts of the active tenant', function () {
    $mine = Client::factory()->create(['tenant_id' => $this->docking->id, 'name' => 'Docking Client']);
    $theirs = Client::factory()->create(['tenant_id' => $this->site->id, 'name' => 'Site Client']);
    Vessel::factory()->create(['tenant_id' => $this->docking->id, 'client_id' => $mine->id, 'name' => 'MV Docking']);
    Vessel::factory()->create(['tenant_id' => $this->site->id, 'client_id' => $theirs->id, 'name' => 'MV Site']);
    Contact::factory()->create(['tenant_id' => $this->docking->id, 'client_id' => $mine->id, 'name' => 'Docking Person']);
    Contact::factory()->create(['tenant_id' => $this->site->id, 'client_id' => $theirs->id, 'name' => 'Site Person']);

    $this->actingAs($this->manager);

    $this->get('/app/docking/clients')->assertOk()->assertSee('Docking Client')->assertDontSee('Site Client');
    $this->get('/app/docking/vessels')->assertOk()->assertSee('MV Docking')->assertDontSee('MV Site');
    $this->get('/app/docking/contacts')->assertOk()->assertSee('Docking Person')->assertDontSee('Site Person');
});

it('does not let a user open a client of another tenant', function () {
    $theirs = Client::factory()->create(['tenant_id' => $this->site->id]);

    ($this->actAs)($this->manager, $this->docking);

    $this->get("/app/docking/clients/{$theirs->id}/edit")->assertNotFound();
});

it('assigns the active tenant when creating records', function () {
    ($this->actAs)($this->manager, $this->docking);

    Livewire::test(CreateClient::class)
        ->fillForm(['name' => 'PT Samudera', 'code' => 'SMD'])
        ->call('create')
        ->assertHasNoFormErrors();

    $client = Client::firstWhere('code', 'SMD');
    expect($client->tenant_id)->toBe($this->docking->id);

    Livewire::test(CreateVessel::class)
        ->fillForm(['name' => 'MV Test', 'client_id' => $client->id, 'imo_number' => '9123456'])
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::test(CreateContact::class)
        ->fillForm(['name' => 'Budi', 'client_id' => $client->id, 'email' => 'budi@example.com'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Vessel::firstWhere('name', 'MV Test')->tenant_id)->toBe($this->docking->id)
        ->and(Contact::firstWhere('name', 'Budi')->tenant_id)->toBe($this->docking->id);
});

it('rejects a client that belongs to another tenant', function () {
    $theirs = Client::factory()->create(['tenant_id' => $this->site->id]);

    ($this->actAs)($this->manager, $this->docking);

    Livewire::test(CreateVessel::class)
        ->fillForm(['name' => 'MV Intruder', 'client_id' => $theirs->id])
        ->call('create')
        ->assertHasFormErrors(['client_id']);

    Livewire::test(CreateContact::class)
        ->fillForm(['name' => 'Intruder', 'client_id' => $theirs->id])
        ->call('create')
        ->assertHasFormErrors(['client_id']);

    expect(Vessel::count())->toBe(0)->and(Contact::count())->toBe(0);
});

it('requires unique client codes and IMO numbers within a tenant', function () {
    $client = Client::factory()->create(['tenant_id' => $this->docking->id, 'code' => 'ABC']);
    Vessel::factory()->create(['tenant_id' => $this->docking->id, 'client_id' => $client->id, 'imo_number' => '9111111']);

    ($this->actAs)($this->manager, $this->docking);

    Livewire::test(CreateClient::class)
        ->fillForm(['name' => 'Other', 'code' => 'ABC'])
        ->call('create')
        ->assertHasFormErrors(['code']);

    Livewire::test(CreateVessel::class)
        ->fillForm(['name' => 'Other', 'client_id' => $client->id, 'imo_number' => '9111111'])
        ->call('create')
        ->assertHasFormErrors(['imo_number']);
});

it('lets members view but not manage master data', function () {
    $client = Client::factory()->create(['tenant_id' => $this->docking->id]);

    ($this->actAs)($this->member, $this->docking);

    expect($this->member->can('viewAny', Client::class))->toBeTrue()
        ->and($this->member->can('view', $client))->toBeTrue()
        ->and($this->member->can('create', Client::class))->toBeFalse()
        ->and($this->member->can('update', $client))->toBeFalse()
        ->and($this->member->can('delete', $client))->toBeFalse()
        ->and($this->member->can('create', Vessel::class))->toBeFalse()
        ->and($this->member->can('create', Contact::class))->toBeFalse();

    $this->get("/app/docking/clients/{$client->id}/edit")->assertForbidden();
});

it('does not carry manager permissions from one tenant to another', function () {
    $client = Client::factory()->create(['tenant_id' => $this->site->id]);

    ($this->actAs)($this->manager, $this->docking);
    expect($this->manager->can('create', Client::class))->toBeTrue();

    ($this->actAs)($this->manager, $this->site);
    expect($this->manager->fresh()->can('create', Client::class))->toBeFalse()
        ->and($this->manager->fresh()->can('update', $client))->toBeFalse();
});

it('lets a manager update and soft delete a client', function () {
    $client = Client::factory()->create(['tenant_id' => $this->docking->id]);

    ($this->actAs)($this->manager, $this->docking);

    Livewire::test(EditClient::class, ['record' => $client->getKey()])
        ->fillForm(['name' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($client->fresh()->name)->toBe('Renamed');

    $client->delete();
    expect(Client::withTrashed()->find($client->id))->not->toBeNull();
});

it('lets a super admin manage records of any tenant', function () {
    $client = Client::factory()->create(['tenant_id' => $this->site->id]);

    ($this->actAs)($this->superAdmin, $this->site);

    expect($this->superAdmin->can('update', $client))->toBeTrue()
        ->and($this->superAdmin->can('create', Vessel::class))->toBeTrue();
});

it('accepts a website without a scheme and stores it with https', function () {
    ($this->actAs)($this->manager, $this->docking);

    Livewire::test(CreateClient::class)
        ->fillForm(['name' => 'PT BKB', 'website' => 'www.ptbkb.com'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Client::firstWhere('name', 'PT BKB')->website)->toBe('https://www.ptbkb.com');

    Livewire::test(CreateClient::class)
        ->fillForm(['name' => 'Bad Site', 'website' => 'not a url'])
        ->call('create')
        ->assertHasFormErrors(['website']);
});
