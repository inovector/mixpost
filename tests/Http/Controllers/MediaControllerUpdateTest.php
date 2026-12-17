<?php

use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\Models\User;

beforeEach(function () {
    test()->user = User::factory()->create();
});

it('renames a media file', function () {
    $this->actingAs(test()->user);

    $media = Media::factory()->create(['name' => 'old.png']);

    $this->putJson(route('mixpost.media.update', ['media' => $media->id]), ['name' => '  new name.png '])
        ->assertOk()
        ->assertJsonPath('id', $media->id)
        ->assertJsonPath('name', 'new name.png');

    expect($media->fresh()->name)->toBe('new name.png');
});

it('requires a name to rename a media file', function () {
    $this->actingAs(test()->user);

    $media = Media::factory()->create(['name' => 'old.png']);

    $this->putJson(route('mixpost.media.update', ['media' => $media->id]), ['name' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    expect($media->fresh()->name)->toBe('old.png');
});

it('returns not found when renaming a missing media file', function () {
    $this->actingAs(test()->user);

    $this->putJson(route('mixpost.media.update', ['media' => 999]), ['name' => 'new.png'])
        ->assertNotFound();
});
