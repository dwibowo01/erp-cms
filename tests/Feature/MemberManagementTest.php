<?php

use App\Filament\App\Resources\Users\Pages\CreateUser;
use App\Filament\App\Resources\Users\Pages\EditUser;
use App\Filament\App\Resources\Users\Pages\ListUsers;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantRoleService;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->docking = Tenant::factory()->create(['name' => 'Docking', 'slug' => 'docking']);
    $this->site = Tenant::factory()->create(['name' => 'Site', 'slug' => 'site']);

    foreach (['Super Admin', 'Tenant Admin', 'Project Manager', 'Member'] as $role) {
        Role::findOrCreate($role, 'web');
    }

    $this->service = app(TenantRoleService::class);

    $this->admin = User::factory()->create();
    $this->service->addMember($this->admin, $this->docking, 'Tenant Admin');
    $this->service->addMember($this->admin, $this->site, 'Member');

    $this->member = User::factory()->create(['name' => 'Docking Member']);
    $this->service->addMember($this->member, $this->docking, 'Member');

    $this->siteOnly = User::factory()->create(['name' => 'Site Only']);
    $this->service->addMember($this->siteOnly, $this->site, 'Member');

    $this->actAs = function (User $user, Tenant $tenant) {
        $this->actingAs($user);
        Filament::setCurrentPanel('app');
        Filament::setTenant($tenant);
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());
    };
});

it('lists only the members of the active tenant', function () {
    ($this->actAs)($this->admin, $this->docking);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$this->admin, $this->member])
        ->assertCanNotSeeTableRecords([$this->siteOnly]);
});

it('hides the member screen from non tenant admins', function () {
    ($this->actAs)($this->admin, $this->site);

    $this->get('/app/site/members')->assertForbidden();
});

it('does not let a tenant admin open a member of another tenant', function () {
    ($this->actAs)($this->admin, $this->docking);

    $this->get('/app/docking/members/'.$this->siteOnly->getKey().'/edit')->assertNotFound();
});

it('creates a member in the active tenant with the selected role', function () {
    ($this->actAs)($this->admin, $this->docking);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'New Person',
            'email' => 'new@example.com',
            'password' => 'secret-pass',
            'role' => 'Project Manager',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = User::where('email', 'new@example.com')->firstOrFail();

    expect($created->tenants->pluck('id')->all())->toBe([$this->docking->id])
        ->and($this->service->roleFor($created, $this->docking))->toBe('Project Manager')
        ->and($this->service->roleFor($created, $this->site))->toBeNull();
});

it('validates the member form', function () {
    ($this->actAs)($this->admin, $this->docking);

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => '', 'email' => $this->member->email, 'password' => '', 'role' => null])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'email' => 'unique', 'password' => 'required', 'role' => 'required']);
});

it('updates a member and changes the role only in the active tenant', function () {
    $this->service->addMember($this->member, $this->site, 'Member');
    ($this->actAs)($this->admin, $this->docking);

    Livewire::test(EditUser::class, ['record' => $this->member->getKey()])
        ->assertFormSet(['name' => 'Docking Member', 'role' => 'Member'])
        ->fillForm(['name' => 'Renamed', 'role' => 'Project Manager'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->member->fresh()->name)->toBe('Renamed')
        ->and($this->service->roleFor($this->member, $this->docking))->toBe('Project Manager')
        ->and($this->service->roleFor($this->member, $this->site))->toBe('Member');
});

it('keeps the password when it is left empty on edit', function () {
    $hash = $this->member->password;
    ($this->actAs)($this->admin, $this->docking);

    Livewire::test(EditUser::class, ['record' => $this->member->getKey()])
        ->fillForm(['password' => ''])
        ->call('save');

    expect($this->member->fresh()->password)->toBe($hash);
});

it('deletes a member who only belongs to the active tenant', function () {
    ($this->actAs)($this->admin, $this->docking);

    Livewire::test(EditUser::class, ['record' => $this->member->getKey()])
        ->callAction(DeleteAction::class);

    expect(User::find($this->member->getKey()))->toBeNull();
});

it('only removes the tenant membership when the member belongs to other tenants', function () {
    $this->service->addMember($this->member, $this->site, 'Member');
    ($this->actAs)($this->admin, $this->docking);

    Livewire::test(EditUser::class, ['record' => $this->member->getKey()])
        ->callAction(DeleteAction::class);

    $member = User::find($this->member->getKey());

    expect($member)->not->toBeNull()
        ->and($member->tenants->pluck('id')->all())->toBe([$this->site->id])
        ->and($this->service->roleFor($member, $this->docking))->toBeNull()
        ->and($this->service->roleFor($member, $this->site))->toBe('Member');
});

it('does not let a tenant admin delete themselves or a super admin', function () {
    $superAdmin = User::factory()->create();
    $this->service->addMember($superAdmin, $this->docking, 'Super Admin');
    ($this->actAs)($this->admin, $this->docking);

    expect($this->admin->can('delete', $this->admin))->toBeFalse()
        ->and($this->admin->can('update', $superAdmin))->toBeFalse()
        ->and($this->admin->can('delete', $superAdmin))->toBeFalse();
});

it('keeps a tenant admin of one tenant from administering another', function () {
    ($this->actAs)($this->admin, $this->site);

    expect($this->admin->can('viewAny', User::class))->toBeFalse()
        ->and($this->admin->can('create', User::class))->toBeFalse();
});

it('lets a super admin bypass tenant restrictions', function () {
    $superAdmin = User::factory()->create();
    $this->service->addMember($superAdmin, $this->docking, 'Super Admin');

    expect($superAdmin->can('viewAny', User::class))->toBeTrue()
        ->and($superAdmin->canAccessTenant($this->site))->toBeTrue()
        ->and($superAdmin->getTenants(Filament::getPanel('app'))->pluck('slug')->sort()->values()->all())
        ->toBe(['docking', 'site']);
});

it('does not let a regular member access an unrelated tenant', function () {
    expect($this->member->canAccessTenant($this->site))->toBeFalse()
        ->and($this->member->canAccessTenant($this->docking))->toBeTrue();
});

it('adds an existing user from another tenant with a role', function () {
    ($this->actAs)($this->admin, $this->docking);

    Livewire::test(ListUsers::class)
        ->callAction('addExistingUser', ['email' => $this->siteOnly->email, 'role' => 'Project Manager'])
        ->assertHasNoActionErrors()
        ->assertNotified();

    expect($this->siteOnly->fresh()->tenants->pluck('id')->sort()->values()->all())->toBe([$this->docking->id, $this->site->id])
        ->and($this->service->roleFor($this->siteOnly, $this->docking))->toBe('Project Manager')
        ->and($this->service->roleFor($this->siteOnly, $this->site))->toBe('Member');
});

it('rejects adding an unknown email, an existing member or a super admin', function (string $case) {
    $superAdmin = User::factory()->create();
    $this->service->addMember($superAdmin, $this->site, 'Super Admin');
    ($this->actAs)($this->admin, $this->docking);

    $email = match ($case) {
        'unknown' => 'nobody@example.com',
        'member' => $this->member->email,
        'super admin' => $superAdmin->email,
    };

    Livewire::test(ListUsers::class)
        ->callAction('addExistingUser', ['email' => $email, 'role' => 'Member'])
        ->assertHasActionErrors(['email']);

    expect($superAdmin->fresh()->tenants->pluck('id')->all())->toBe([$this->site->id]);
})->with(['unknown', 'member', 'super admin']);
