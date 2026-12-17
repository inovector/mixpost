<?php

use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\Models\User;

beforeEach(function () {
    test()->user = User::factory()->create();
});

it('fetch uploaded media files', function () {
    $this->actingAs(test()->user);

    Media::factory()->count(10)->state([
        'disk' => config('mixpost.disk'),
    ])->create();

    $response = $this->getJson(route('mixpost.media.fetchUploads'));

    $response->assertStatus(200);

    $response->assertJsonStructure([
        'data',
    ]);

    expect(count($response->json('data')))->toBe(10);
});

it('fetch uploaded media files with pagination', function () {
    $this->actingAs(test()->user);

    Media::factory()->count(50)->state([
        'disk' => config('mixpost.disk'),
    ])->create();

    $response = $this->getJson(route('mixpost.media.fetchUploads'));

    $response->assertStatus(200);

    $response->assertJsonStructure([
        'data',
        'links',
        'meta',
    ]);

    expect(count($response->json('data')))->toBe(30)
        ->and($response->json('links')['next'] !== null)->toBeTrue();
});

function mediaFile(string $name, string $mimeType, int $size = 10, ?string $createdAt = null): Media
{
    return Media::factory()->create([
        'name' => $name,
        'mime_type' => $mimeType,
        'disk' => config('mixpost.disk'),
        'size' => $size,
        'size_total' => $size,
        'created_at' => $createdAt ?? now(),
    ]);
}

function fetchedNames(array $params): array
{
    return collect(test()->getJson(route('mixpost.media.fetchUploads', $params))->assertOk()->json('data'))
        ->pluck('name')
        ->all();
}

it('searches media files by name', function () {
    $this->actingAs(test()->user);

    mediaFile('summer-beach.jpg', 'image/jpeg');
    mediaFile('Winter.png', 'image/png');

    expect(fetchedNames(['keyword' => 'beach']))->toBe(['summer-beach.jpg'])
        ->and(fetchedNames(['keyword' => 'WINTER']))->toBe(['Winter.png']);
});

it('filters media files by type', function () {
    $this->actingAs(test()->user);

    mediaFile('photo.jpg', 'image/jpeg');
    mediaFile('funny.gif', 'image/gif');
    mediaFile('clip.mp4', 'video/mp4');

    expect(fetchedNames(['type' => ['image']]))->toBe(['photo.jpg'])
        ->and(fetchedNames(['type' => ['gif']]))->toBe(['funny.gif'])
        ->and(fetchedNames(['type' => ['video']]))->toBe(['clip.mp4'])
        ->and(fetchedNames(['type' => ['image', 'video']]))->toEqualCanonicalizing(['photo.jpg', 'clip.mp4'])
        ->and(fetchedNames(['type' => ['unknown']]))->toHaveCount(3);
});

it('sorts media files', function () {
    $this->actingAs(test()->user);

    mediaFile('b.jpg', 'image/jpeg', 300, '2026-01-01 10:00:00');
    mediaFile('a.jpg', 'image/jpeg', 100, '2026-01-02 10:00:00');
    mediaFile('c.jpg', 'image/jpeg', 200, '2026-01-03 10:00:00');

    expect(fetchedNames([]))->toBe(['c.jpg', 'a.jpg', 'b.jpg'])
        ->and(fetchedNames(['sort' => 'newest']))->toBe(['c.jpg', 'a.jpg', 'b.jpg'])
        ->and(fetchedNames(['sort' => 'oldest']))->toBe(['b.jpg', 'a.jpg', 'c.jpg'])
        ->and(fetchedNames(['sort' => 'name']))->toBe(['a.jpg', 'b.jpg', 'c.jpg'])
        ->and(fetchedNames(['sort' => 'size']))->toBe(['b.jpg', 'c.jpg', 'a.jpg'])
        ->and(fetchedNames(['sort' => 'bogus']))->toBe(['c.jpg', 'a.jpg', 'b.jpg']);
});
