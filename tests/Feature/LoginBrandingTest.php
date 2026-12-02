<?php

it('shows the branded background and logo on both login pages', function (string $path) {
    $this->get($path)
        ->assertOk()
        ->assertSee('storage/Website_Slider.jpg', false)
        ->assertSee('storage/logo_caputra.png', false);
})->with(['/app/login', '/admin/login']);

it('has the branding images available in public storage', function () {
    expect(is_file(storage_path('app/public/Website_Slider.jpg')))->toBeTrue()
        ->and(is_file(storage_path('app/public/logo_caputra.png')))->toBeTrue();
});
