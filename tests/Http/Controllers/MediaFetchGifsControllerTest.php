<?php

use Illuminate\Support\Facades\Http;
use Inovector\Mixpost\Models\Service;
use Inovector\Mixpost\Models\User;

beforeEach(function () {
    test()->user = User::factory()->create();
});

function giphyItem(string $id): array
{
    return [
        'id' => $id,
        'title' => "GIF $id",
        'url' => "https://giphy.com/gifs/$id",
        'images' => [
            'original' => ['url' => "https://media.giphy.com/media/$id/giphy.gif"],
            'fixed_height' => ['url' => "https://media.giphy.com/media/$id/200.gif"],
        ],
    ];
}

it('forbids fetching gifs when Giphy is not configured', function () {
    $this->actingAs(test()->user);

    Http::fake();

    $this->getJson(route('mixpost.media.fetchGifs'))->assertForbidden();

    Http::assertNothingSent();
});

it('fetches gifs from Giphy', function () {
    $this->actingAs(test()->user);

    Service::create([
        'name' => 'giphy',
        'configuration' => ['client_id' => 'giphy-key'],
        'active' => true,
    ]);

    Http::fake([
        'api.giphy.com/*' => Http::response(['data' => [giphyItem('abc'), giphyItem('def')]]),
    ]);

    $response = $this->getJson(route('mixpost.media.fetchGifs', ['keyword' => 'cats', 'page' => 2]))
        ->assertOk();

    expect($response->json('data'))->toHaveCount(2)
        ->and($response->json('data.0'))->toMatchArray([
            'id' => 'abc',
            'name' => 'GIF abc',
            'mime_type' => 'image/gif',
            'url' => 'https://media.giphy.com/media/abc/giphy.gif',
            'thumb_url' => 'https://media.giphy.com/media/abc/200.gif',
            'credit_url' => 'https://giphy.com/gifs/abc',
        ])
        ->and($response->json('links.next'))->toBe('?page=3');

    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://api.giphy.com/v1/gifs/search')
        && $request['api_key'] === 'giphy-key'
        && $request['q'] === 'cats'
        && $request['limit'] === 30
        && $request['offset'] === 30
    );
});
