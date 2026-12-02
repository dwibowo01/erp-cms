<?php

use App\Filament\App\Resources\Users\Pages\CreateUser;
use App\Filament\App\Resources\Users\Pages\EditUser;
use App\Filament\App\Resources\Users\Pages\ListUsers;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantRoleService;
use Database\Seeders\RoleSeeder;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);

    $this->docking = Tenant::factory()->create(['name' => 'Docking', 'slug' => 'docking']);
    $this->site = Tenant::factory()->create(['name' => 'Site', 'slug' => 'site']);

    $this->service = app(TenantRoleService::class);

    $this->admin = User::factory()->create(['name' => 'Admin One']);
    $this->service->addMember($this->admin, $this->docking, 'Tenant Admin');

    $this->otherAdmin = User::factory()->create(['name' => 'Admin Two']);
    $this->service->addMember($this->otherAdmin, $this->docking, 'Tenant Admin');

    $this->member = User::factory()->create(['name' => 'Plain Member']);
    $this->service->addMember($this->member, $this->docking, 'Member');

    $this->siteAdmin = User::factory()->create();
    $this->service->addMember($this->siteAdmin, $this->site, 'Tenant Admin');

    $this->siteOnly = User::factory()->create(['name' => 'Site Only']);
    $this->service->addMember($this->siteOnly, $this->site, 'Member');

    $this->actingAs($this->admin);
    Filament::setCurrentPanel('app');
    Filament::setTenant($this->docking);
    app(PermissionRegistrar::class)->setPermissionsTeamId($this->docking->getKey());

    $this->titles = fn (User $user): array => $user->notifications()->get()->pluck('data.title')->all();
});

it('notifies the other tenant admins when a member is created', function () {
    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Fresh Face', 'email' => 'fresh@example.com', 'password' => 'password123', 'role' => 'Member'])
        ->call('create')
        ->assertHasNoFormErrors();

    $notification = $this->otherAdmin->notifications()->first();

    expect($notification->data['title'])->toBe('Member created')
        ->and($notification->data['body'])->toBe('Admin One created member "Fresh Face" in Docking.')
        ->and($notification->data['actions'][0]['url'])->toContain('/app/docking/members/')
        ->and($this->admin->notifications()->first()->data['body'])->toBe('You created member "Fresh Face" in Docking.')
        ->and(($this->titles)($this->member))->toBe([])
        ->and(($this->titles)($this->siteAdmin))->toBe([]);
});

it('notifies the other tenant admins when an existing user is added', function () {
    Livewire::test(ListUsers::class)
        ->callAction('addExistingUser', ['email' => $this->siteOnly->email, 'role' => 'Member'])
        ->assertHasNoActionErrors();

    expect($this->otherAdmin->notifications()->first()->data['body'])
        ->toBe('Admin One added existing user "Site Only" to Docking.')
        ->and(($this->titles)($this->otherAdmin))->toBe(['Member added'])
        ->and(($this->titles)($this->siteAdmin))->toBe([]);
});

it('notifies when a member is edited, but not when nothing changed', function () {
    Livewire::test(EditUser::class, ['record' => $this->member->getKey()])
        ->fillForm(['role' => 'Member'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(($this->titles)($this->otherAdmin))->toBe([]);

    Livewire::test(EditUser::class, ['record' => $this->member->getKey()])
        ->fillForm(['role' => 'Project Manager'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(($this->titles)($this->otherAdmin))->toBe(['Member updated']);
});

it('notifies when a member is removed, without a link to the record', function () {
    Livewire::test(EditUser::class, ['record' => $this->member->getKey()])
        ->callAction(DeleteAction::class);

    $notification = $this->otherAdmin->notifications()->first();

    expect($notification->data['title'])->toBe('Member removed')
        ->and($notification->data['body'])->toBe('Admin One removed member "Plain Member" from Docking.')
        ->and($notification->data['actions'])->toBe([]);
});

it('tells an existing user they were added, once, even when added as tenant admin', function () {
    Livewire::test(ListUsers::class)
        ->callAction('addExistingUser', ['email' => $this->siteOnly->email, 'role' => 'Tenant Admin'])
        ->assertHasNoActionErrors();

    $notifications = $this->siteOnly->notifications()->get();

    expect($notifications)->toHaveCount(1)
        ->and($notifications->first()->data['title'])->toBe('You were added to Docking')
        ->and($notifications->first()->data['body'])->toBe('Admin One added you to Docking as Tenant Admin.')
        ->and($notifications->first()->data['actions'][0]['url'])->toContain('/app/docking');
});

it('tells a removed member they were removed when their account survives', function () {
    $this->service->addMember($this->member, $this->site, 'Member');

    Livewire::test(EditUser::class, ['record' => $this->member->getKey()])
        ->callAction(DeleteAction::class);

    $notification = $this->member->notifications()->first();

    expect($notification->data['title'])->toBe('You were removed from Docking')
        ->and($notification->data['body'])->toBe('Admin One removed you from Docking.')
        ->and($notification->data['actions'])->toBe([]);
});

it('does not notify a removed member whose account was deleted', function () {
    $memberId = $this->member->getKey();

    Livewire::test(EditUser::class, ['record' => $memberId])
        ->callAction(DeleteAction::class);

    expect(User::find($memberId))->toBeNull()
        ->and(DB::table('notifications')->where('notifiable_id', $memberId)->count())->toBe(0);
});

it('tells a newly created member they were added to the tenant', function () {
    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Fresh Face', 'email' => 'fresh@example.com', 'password' => 'password123', 'role' => 'Project Manager'])
        ->call('create')
        ->assertHasNoFormErrors();

    $notifications = User::firstWhere('email', 'fresh@example.com')->notifications()->get();

    expect($notifications)->toHaveCount(1)
        ->and($notifications->first()->data['title'])->toBe('You were added to Docking')
        ->and($notifications->first()->data['body'])->toBe('Admin One added you to Docking as Project Manager.');
});
