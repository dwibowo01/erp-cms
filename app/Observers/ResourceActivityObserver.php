<?php

namespace App\Observers;

use App\Models\User;
use App\Services\ResourceNotificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Turns create, edit and delete of tenant records into database notifications.
 */
class ResourceActivityObserver
{
    public function __construct(private ResourceNotificationService $notifications) {}

    public function created(Model $record): void
    {
        $this->notify($record, ResourceNotificationService::CREATED);
    }

    public function updated(Model $record): void
    {
        $meaningfulChanges = collect($record->getChanges())->except('updated_at', 'deleted_at');

        if ($meaningfulChanges->isNotEmpty()) {
            $this->notify($record, ResourceNotificationService::UPDATED);
        }
    }

    /**
     * Fires for soft deletes and force deletes alike.
     */
    public function deleted(Model $record): void
    {
        $this->notify($record, ResourceNotificationService::DELETED);
    }

    private function notify(Model $record, string $event): void
    {
        $actor = Auth::user();

        $this->notifications->notify($record, $event, $actor instanceof User ? $actor : null);
    }
}
