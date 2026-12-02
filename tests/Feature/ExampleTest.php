<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests visiting the site root are redirected to the app login', function () {
    $this->get('/')->assertRedirect(route('filament.app.auth.login'));
});

test('signed in users visiting the site root are sent into the app', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertRedirect(route('filament.app.tenant'));
});
