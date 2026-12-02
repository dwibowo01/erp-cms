<?php

use App\Models\Tenant;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the unread count in the sidebar and keeps it refreshing', function () {
    $tenant = Tenant::factory()->create(['slug' => 'docking']);
    $user = User::factory()->create();
    $tenant->users()->attach($user);

    Notification::make()->title('First')->sendToDatabase($user);
    Notification::make()->title('Second')->sendToDatabase($user);

    $this->actingAs($user)
        ->get('/app/docking')
        ->assertOk()
        ->assertSee('fi-sidebar-item-badge-ctn', false)
        ->assertSee('wire:poll.30s', false)
        ->assertSee('x-on:database-notifications-sent.window.camel', false);
});
