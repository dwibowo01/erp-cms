<?php

it('defaults to Indonesian', function () {
    $this->get('/admin/login')->assertOk();

    expect(app()->getLocale())->toBe('id');
});

it('switches the locale and remembers it', function () {
    $this->get(route('locale.switch', 'en'))->assertRedirect();

    $this->get('/admin/login')->assertOk();

    expect(session('locale'))->toBe('en')
        ->and(app()->getLocale())->toBe('en');
});

it('rejects an unsupported locale', function () {
    $this->get(route('locale.switch', 'xx'))->assertNotFound();
});

it('shows the language switcher on the login page', function () {
    $this->get('/app/login')->assertOk()->assertSee('Bahasa Indonesia')->assertSee('English');
});
