<?php

use Inovector\Mixpost\Models\User;

it('serves the admin console under the admin prefix', function () {
    expect(route('mixpost.services.index', [], false))->toBe('/admin/services')
        ->and(route('mixpost.settings.index', [], false))->toBe('/admin/settings')
        ->and(route('mixpost.system.status', [], false))->toBe('/admin/system/status')
        ->and(route('mixpost.system.logs.index', [], false))->toBe('/admin/system/logs');
});

it('redirects the admin console root to services', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/admin')->assertRedirect(route('mixpost.services.index'));
});
