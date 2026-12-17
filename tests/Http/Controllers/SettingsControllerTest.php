<?php

use Inovector\Mixpost\Facades\Settings;
use Inovector\Mixpost\Models\Setting;
use Inovector\Mixpost\Models\User;

beforeEach(function () {
    test()->user = User::factory()->create();
});

it('can update the settings', function () {
    $this->actingAs(test()->user);

    Settings::put('timezone', 'Europe/Chisinau');

    $this->putJson(route('mixpost.settings.update'), ['admin_email' => 'test@mail.com'])->assertStatus(302);

    expect(Settings::getFromCache('admin_email'))->toEqual('test@mail.com')
        // The preferences belong to the profile page: saving the admin settings leaves them as they are.
        ->and(Settings::getFromCache('timezone'))->toEqual('Europe/Chisinau')
        ->and(Setting::where('name', 'timezone')->exists())->toBeFalse();
});

it('can show validation on update the settings', function () {
    $this->actingAs(test()->user);

    $this->putJson(route('mixpost.settings.update'))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['admin_email']);
});

it('can update the preferences', function () {
    $this->actingAs(test()->user);

    $data = [
        'timezone' => 'Europe/Chisinau',
        'time_format' => 24,
        'week_starts_on' => 0,
        'appearance' => 'dark',
    ];

    $this->putJson(route('mixpost.profile.updatePreferences'), $data)->assertStatus(302);

    expect(Setting::whereIn('name', array_keys($data))->count())->toBe(4)
        ->and(Setting::where('name', 'admin_email')->exists())->toBeFalse()
        ->and(Settings::getFromCache('timezone'))->toEqual('Europe/Chisinau')
        ->and(Settings::getFromCache('time_format'))->toEqual(24)
        ->and(Settings::getFromCache('week_starts_on'))->toEqual(0)
        ->and(Settings::getFromCache('appearance'))->toBe('dark');
});

it('can show validation on update the preferences', function () {
    $this->actingAs(test()->user);

    $this->putJson(route('mixpost.profile.updatePreferences'), ['appearance' => 'sepia'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['timezone', 'time_format', 'week_starts_on', 'appearance']);
});

it('shows the preferences on the profile page', function () {
    $this->actingAs(test()->user);

    $this->get(route('mixpost.profile.index'))
        ->assertInertia(fn ($page) => $page
            ->component('Profile')
            ->where('settings.appearance', 'light')
            ->has('settings.timezone')
            ->has('timezoneList'));
});

it('can prevent unauthorized users to update the settings', function () {
    $this->putJson(route('mixpost.settings.update'))->assertUnauthorized();
});

it('can prevent unauthorized users to update the preferences', function () {
    $this->putJson(route('mixpost.profile.updatePreferences'))->assertUnauthorized();
});
