<?php

use App\Filament\App\Pages\Dashboard;
use App\Filament\App\Widgets\DockingStatsOverview;
use App\Filament\App\Widgets\VesselsDockedChart;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('renders the demo dashboard widgets', function () {
    Livewire::test(DockingStatsOverview::class)->assertSee('Vessels in Dock');
    Livewire::test(VesselsDockedChart::class)->assertSee('Vessels Docked per Month');
});

it('shows the demo widgets only on the docking dashboard', function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel('app');

    Filament::setTenant(Tenant::factory()->create(['slug' => 'docking']));
    expect((new Dashboard)->getWidgets())->toBe([DockingStatsOverview::class, VesselsDockedChart::class]);

    Filament::setTenant(Tenant::factory()->create(['slug' => 'site']));
    expect((new Dashboard)->getWidgets())->toBe([AccountWidget::class, FilamentInfoWidget::class]);
});

it('shows the unread notification count as a sidebar badge', function () {
    $tenant = Tenant::factory()->create(['slug' => 'docking']);
    $user = User::factory()->create();
    $tenant->users()->attach($user);

    Notification::make()->title('Dock slot confirmed')->sendToDatabase($user);
    Notification::make()->title('Quotation approved')->sendToDatabase($user);

    $this->actingAs($user);
    Filament::setCurrentPanel('app');
    Filament::setTenant($tenant);

    $item = collect(Filament::getNavigation())->flatMap->getItems()->first(fn ($item) => $item->getLabel() === 'Notifications');

    expect($item->getBadge())->toBe('2')
        ->and($item->getBadgeColor())->toBe('danger');
});
