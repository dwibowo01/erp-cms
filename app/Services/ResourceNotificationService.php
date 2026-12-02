<?php

namespace App\Services;

use App\Filament\App\Pages\Dashboard;
use App\Filament\App\Resources\Clients\ClientResource;
use App\Filament\App\Resources\Contacts\ContactResource;
use App\Filament\App\Resources\Users\UserResource;
use App\Filament\App\Resources\Vessels\VesselResource;
use App\Models\Client;
use App\Models\Contact;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vessel;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Component;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/**
 * Sends database notifications about changes inside a tenant.
 *
 * Tenant records go to the other members who may view that kind of record;
 * member changes go to the other Tenant Admins of the tenant.
 */
class ResourceNotificationService
{
    public const CREATED = 'created';

    public const UPDATED = 'updated';

    public const DELETED = 'deleted';

    /**
     * An existing user was added to the tenant.
     */
    public const ADDED = 'added';

    /**
     * A member was removed from the tenant.
     */
    public const REMOVED = 'removed';

    /**
     * Model => [label, permission prefix, Filament resource].
     *
     * @var array<class-string<Model>, array{label: string, permission: string, resource: class-string}>
     */
    private const RESOURCES = [
        Client::class => ['label' => 'Client', 'permission' => 'clients', 'resource' => ClientResource::class],
        Vessel::class => ['label' => 'Vessel', 'permission' => 'vessels', 'resource' => VesselResource::class],
        Contact::class => ['label' => 'Contact', 'permission' => 'contacts', 'resource' => ContactResource::class],
    ];

    public function __construct(
        private PermissionRegistrar $permissionRegistrar,
        private TenantRoleService $tenantRoleService,
    ) {}

    public function supports(Model $record): bool
    {
        return isset(self::RESOURCES[$record::class]);
    }

    /**
     * @param  self::CREATED|self::UPDATED|self::DELETED  $event
     */
    public function notify(Model $record, string $event, ?User $actor): void
    {
        $tenant = Tenant::find($record->getAttribute('tenant_id'));

        if (! $actor || ! $tenant || ! $this->supports($record)) {
            return;
        }

        $config = self::RESOURCES[$record::class];
        $name = (string) $record->getAttribute('name');

        $this->send(
            tenant: $tenant,
            actor: $actor,
            event: $event,
            title: "{$config['label']} {$event}",
            resourceKey: $config['permission'],
            action: "{$event} {$config['label']} \"{$name}\" in {$tenant->name}",
            isRecipient: fn (User $user): bool => $user->can("{$config['permission']}.view"),
            url: $event === self::DELETED
                ? null
                : $config['resource']::getUrl('edit', ['record' => $record], panel: 'app', tenant: $tenant),
        );
    }

    /**
     * Tell the other Tenant Admins (and the actor) that a member was created, added, updated or removed.
     *
     * @param  self::CREATED|self::ADDED|self::UPDATED|self::REMOVED  $event
     */
    public function notifyMember(User $member, Tenant $tenant, string $event, ?User $actor): void
    {
        if (! $actor) {
            return;
        }

        $action = match ($event) {
            self::CREATED => "created member \"{$member->name}\" in {$tenant->name}",
            self::ADDED => "added existing user \"{$member->name}\" to {$tenant->name}",
            self::UPDATED => "updated member \"{$member->name}\" in {$tenant->name}",
            default => "removed member \"{$member->name}\" from {$tenant->name}",
        };

        $this->send(
            tenant: $tenant,
            actor: $actor,
            event: $event,
            title: "Member {$event}",
            resourceKey: 'members',
            action: $action,
            isRecipient: fn (User $user): bool => $user->hasRole('Tenant Admin'),
            url: $event === self::REMOVED
                ? null
                : UserResource::getUrl('edit', ['record' => $member], panel: 'app', tenant: $tenant),
            excludedUserIds: [$member->getKey()],
        );

        if (in_array($event, [self::CREATED, self::ADDED, self::REMOVED], true)) {
            $this->notifyAffectedMember($member, $tenant, $event, $actor);
        }
    }

    /**
     * Tell the person themselves that they were created in, added to or removed from the tenant.
     * A removed user whose account was deleted along with the last membership is skipped.
     */
    private function notifyAffectedMember(User $member, Tenant $tenant, string $event, User $actor): void
    {
        if (! $member->exists) {
            return;
        }

        $added = in_array($event, [self::CREATED, self::ADDED], true);
        $role = $added ? $this->tenantRoleService->roleFor($member, $tenant) : null;

        $notification = Notification::make()
            ->title($added ? "You were added to {$tenant->name}" : "You were removed from {$tenant->name}")
            ->body($added
                ? "{$actor->name} added you to {$tenant->name} as {$role}."
                : "{$actor->name} removed you from {$tenant->name}.")
            ->icon($this->icon($event))
            ->iconColor($this->color($event));

        if ($added) {
            $notification->actions([
                Action::make('open')
                    ->label('Open '.$tenant->name)
                    ->button()
                    ->url(Dashboard::getUrl(panel: 'app', tenant: $tenant))
                    ->markAsRead(),
            ]);
        }

        $this->deliver($notification, $member);
    }

    /**
     * Others get "<actor> <action>."; the actor always gets their own "You <action>." copy.
     *
     * @param  Closure(User): bool  $isRecipient  Evaluated with the Spatie team set to the tenant.
     * @param  list<int>  $excludedUserIds
     */
    private function send(Tenant $tenant, User $actor, string $event, string $title, string $resourceKey, string $action, Closure $isRecipient, ?string $url, array $excludedUserIds = []): void
    {
        $recipients = $this->recipients($tenant, $actor, $isRecipient, $excludedUserIds);

        $build = function (string $body) use ($title, $event, $url, $resourceKey, $tenant): Notification {
            $notification = Notification::make()
                ->title($title)
                ->body($body)
                ->icon($this->icon($event))
                ->iconColor($this->color($event))
                ->viewData(['resource' => $resourceKey, 'tenant' => $tenant->getKey()]);

            if ($url !== null) {
                $notification->actions([
                    Action::make('view')
                        ->label('View')
                        ->button()
                        ->url($url)
                        ->markAsRead(),
                ]);
            }

            return $notification;
        };

        if ($recipients->isNotEmpty()) {
            $this->deliver($build("{$actor->name} {$action}."), $recipients);
        }

        $this->deliver($build("You {$action}."), $actor);

        $this->refreshNotificationBell();
    }

    /**
     * Store the notification right away. Filament's database notification is queued by default,
     * which leaves it waiting in the jobs table whenever no queue worker is running.
     *
     * @param  User|Collection<int, User>  $recipients
     */
    private function deliver(Notification $notification, User|Collection $recipients): void
    {
        foreach (Collection::wrap($recipients) as $recipient) {
            $recipient->notifyNow($notification->toDatabase());
        }
    }

    /**
     * When triggered from a Livewire request (a Filament page), reload the bell so the
     * actor sees their own notification right away instead of after the next poll.
     */
    private function refreshNotificationBell(): void
    {
        $component = Livewire::current();

        if ($component instanceof Component) {
            $component->dispatch('databaseNotificationsSent');
        }
    }

    /**
     * Tenant members, other than the actor, accepted by the callback inside that tenant.
     *
     * @param  Closure(User): bool  $isRecipient
     * @param  list<int>  $excludedUserIds
     * @return Collection<int, User>
     */
    private function recipients(Tenant $tenant, User $actor, Closure $isRecipient, array $excludedUserIds = []): Collection
    {
        $previousTeamId = $this->permissionRegistrar->getPermissionsTeamId();
        $this->permissionRegistrar->setPermissionsTeamId($tenant->getKey());

        try {
            return $tenant->users()
                ->whereKeyNot([$actor->getKey(), ...$excludedUserIds])
                ->get()
                ->filter($isRecipient)
                ->values();
        } finally {
            $this->permissionRegistrar->setPermissionsTeamId($previousTeamId);
        }
    }

    private function icon(string $event): Heroicon
    {
        return match ($event) {
            self::CREATED, self::ADDED => Heroicon::OutlinedPlusCircle,
            self::UPDATED => Heroicon::OutlinedPencilSquare,
            default => Heroicon::OutlinedTrash,
        };
    }

    private function color(string $event): string
    {
        return match ($event) {
            self::CREATED, self::ADDED => 'success',
            self::UPDATED => 'warning',
            default => 'danger',
        };
    }
}
