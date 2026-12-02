<?php

use App\Filament\App\Resources\Clients\ClientResource;
use App\Filament\App\Resources\Clients\Pages\EditClient;
use App\Filament\App\Resources\Contacts\ContactResource;
use App\Filament\App\Resources\Contacts\Pages\EditContact;
use App\Filament\App\Resources\Users\UserResource;
use App\Filament\App\Resources\Vessels\Pages\EditVessel;
use App\Filament\App\Resources\Vessels\VesselResource;
use App\Models\Client;
use App\Models\Contact;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vessel;
use App\Services\ResourceNotificationService;
use App\Services\TenantRoleService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);

    $this->docking = Tenant::factory()->create(['name' => 'Docking', 'slug' => 'docking']);
    $this->site = Tenant::factory()->create(['name' => 'Site', 'slug' => 'site']);

    $service = app(TenantRoleService::class);

    $this->actor = User::factory()->create(['name' => 'Actor']);
    $service->addMember($this->actor, $this->docking, 'Project Manager');

    $this->colleague = User::factory()->create();
    $service->addMember($this->colleague, $this->docking, 'Member');

    $this->otherTenantUser = User::factory()->create();
    $service->addMember($this->otherTenantUser, $this->site, 'Project Manager');

    $this->actingAs($this->actor);
});

it('notifies tenant members when a client, vessel or contact is created', function () {
    $client = Client::factory()->create(['tenant_id' => $this->docking->id, 'name' => 'PT BKB']);
    Vessel::factory()->create(['tenant_id' => $this->docking->id, 'client_id' => $client->id]);
    Contact::factory()->create(['tenant_id' => $this->docking->id, 'client_id' => $client->id]);

    $titles = $this->colleague->notifications->pluck('data.title')->all();

    expect($titles)->toContain('Client created', 'Vessel created', 'Contact created')
        ->and($this->colleague->notifications->firstWhere('data.title', 'Client created')->data['body'])
        ->toBe('Actor created Client "PT BKB" in Docking.');
});

it('gives the actor their own copy and skips members of other tenants', function () {
    Client::factory()->create(['tenant_id' => $this->docking->id, 'name' => 'PT BKB']);

    expect($this->actor->notifications)->toHaveCount(1)
        ->and($this->actor->notifications->first()->data['body'])->toBe('You created Client "PT BKB" in Docking.')
        ->and($this->otherTenantUser->notifications)->toHaveCount(0);
});

it('notifies on edit and delete, but not when nothing meaningful changed', function () {
    $client = Client::factory()->create(['tenant_id' => $this->docking->id, 'name' => 'Old Name']);
    $this->colleague->notifications()->delete();

    $client->touch();
    expect($this->colleague->notifications()->count())->toBe(0);

    $client->update(['name' => 'New Name']);
    $client->delete();

    expect($this->colleague->notifications()->get()->pluck('data.title')->all())
        ->toEqualCanonicalizing(['Client updated', 'Client deleted']);
});

it('links to the record on create and edit but not on delete', function () {
    $client = Client::factory()->create(['tenant_id' => $this->docking->id]);
    $client->delete();

    $created = $this->colleague->notifications->firstWhere('data.title', 'Client created');
    $deleted = $this->colleague->notifications->firstWhere('data.title', 'Client deleted');

    expect($created->data['actions'][0]['url'])->toContain("/app/docking/clients/{$client->id}/edit")
        ->and($deleted->data['actions'])->toBe([]);
});

it('stays quiet without a signed in user', function () {
    auth()->logout();

    Client::factory()->create(['tenant_id' => $this->docking->id]);

    expect($this->colleague->notifications)->toHaveCount(0);
});

it('notifies the actor when editing through the Filament edit pages', function (string $page, string $model) {
    Filament\Facades\Filament::setCurrentPanel('app');
    Filament\Facades\Filament::setTenant($this->docking);
    app(PermissionRegistrar::class)->setPermissionsTeamId($this->docking->getKey());

    $client = Client::factory()->create(['tenant_id' => $this->docking->id]);
    $record = $model === Client::class
        ? $client
        : $model::factory()->create(['tenant_id' => $this->docking->id, 'client_id' => $client->id]);
    $this->actor->notifications()->delete();

    Livewire\Livewire::test($page, ['record' => $record->getKey()])
        ->fillForm(['name' => 'Edited Name'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->actor->notifications()->get()->pluck('data.body')->all())
        ->toContain('You updated '.class_basename($model).' "Edited Name" in Docking.');
})->with([
    [EditClient::class, Client::class],
    [EditVessel::class, Vessel::class],
    [EditContact::class, Contact::class],
]);

it('asks the notification bell to refresh after an edit on a Filament page', function () {
    Filament\Facades\Filament::setCurrentPanel('app');
    Filament\Facades\Filament::setTenant($this->docking);
    app(PermissionRegistrar::class)->setPermissionsTeamId($this->docking->getKey());

    $client = Client::factory()->create(['tenant_id' => $this->docking->id]);

    Livewire\Livewire::test(EditClient::class, ['record' => $client->getKey()])
        ->fillForm(['name' => 'Edited Name'])
        ->call('save')
        ->assertDispatched('databaseNotificationsSent');
});

it('puts the unread count on the matching sidebar link, per tenant', function () {
    Filament\Facades\Filament::setCurrentPanel('app');
    $this->service = app(TenantRoleService::class);
    $this->service->addMember($this->actor, $this->site, 'Project Manager');

    $client = Client::factory()->create(['tenant_id' => $this->docking->id]);
    $client->update(['name' => 'Renamed']);
    Vessel::factory()->create(['tenant_id' => $this->docking->id, 'client_id' => $client->id]);

    Filament\Facades\Filament::setTenant($this->docking);

    expect(ClientResource::getNavigationBadge())->toBe('2')
        ->and(VesselResource::getNavigationBadge())->toBe('1')
        ->and(ContactResource::getNavigationBadge())->toBeNull()
        ->and(UserResource::getNavigationBadge())->toBeNull();

    Filament\Facades\Filament::setTenant($this->site);

    expect(ClientResource::getNavigationBadge())->toBeNull();

    Filament\Facades\Filament::setTenant($this->docking);
    $this->actor->unreadNotifications()->where('data->viewData->resource', 'clients')->get()->each->markAsRead();

    expect(ClientResource::getNavigationBadge())->toBeNull()
        ->and(VesselResource::getNavigationBadge())->toBe('1');
});

it('puts member notifications on the Members link', function () {
    Filament\Facades\Filament::setCurrentPanel('app');
    Filament\Facades\Filament::setTenant($this->docking);
    app(PermissionRegistrar::class)->setPermissionsTeamId($this->docking->getKey());

    app(ResourceNotificationService::class)
        ->notifyMember($this->colleague, $this->docking, 'updated', $this->actor);

    expect(UserResource::getNavigationBadge())->toBe('1')
        ->and(ClientResource::getNavigationBadge())->toBeNull();
});
