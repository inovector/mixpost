<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inovector\Mixpost\Facades\ServiceManager;
use Inovector\Mixpost\Facades\SocialProviderManager;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\ImportedPost;
use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\Models\Metric;
use Inovector\Mixpost\Models\Service;
use Inovector\Mixpost\Models\User;
use Inovector\Mixpost\SocialProviders\Pixelfed\Jobs\ProcessPixelfedMetricsJob;
use Inovector\Mixpost\SocialProviders\Pixelfed\PixelfedProvider;

beforeEach(function () {
    Queue::fake();
    request()->setLaravelSession(app('session')->driver());

    Service::factory()->create([
        'name' => 'pixelfed.pixelfed.social',
        'configuration' => ['client_id' => 'px-client', 'client_secret' => 'px-secret'],
        'active' => true,
    ]);
});

function pixelfedAccount(array $data = []): Account
{
    return Account::factory()->create([
        'provider' => 'pixelfed',
        'provider_id' => uniqid('px_'),
        'username' => 'jane',
        'data' => array_merge(['server' => 'pixelfed.social'], $data),
        'access_token' => ['access_token' => 'tok'],
    ]);
}

function pixelfedProvider(Account $account): PixelfedProvider
{
    return SocialProviderManager::connect('pixelfed', $account->values())
        ->useAccessToken($account->access_token->toArray());
}

function pixelfedPhoto(): Media
{
    Storage::fake('public');
    Storage::disk('public')->put('cat.jpg', 'jpeg-bytes');

    return Media::factory()->create([
        'mime_type' => 'image/jpeg',
        'disk' => 'public',
        'path' => 'cat.jpg',
        'size' => 10,
    ]);
}

it('registers an application on a Pixelfed server', function () {
    $this->actingAs(User::factory()->create());

    Http::fake(['https://gram.social/api/v1/apps' => Http::response(['client_id' => 'gram-id', 'client_secret' => 'gram-secret'])]);

    $this->post(route('mixpost.services.createPixelfedApp'), ['server' => 'https://gram.social/'])
        ->assertNoContent();

    expect(ServiceManager::get('pixelfed.gram.social', 'configuration'))->toMatchArray(['client_id' => 'gram-id'])
        ->and(ServiceManager::get('pixelfed.gram.social', 'active'))->toBeTrue();

    Http::assertSent(fn (Request $request) => $request->url() === 'https://gram.social/api/v1/apps'
        && $request['redirect_uris'] === route('mixpost.callbackSocialProvider', ['provider' => 'pixelfed']));
});

it('reports a server that does not answer', function () {
    $this->actingAs(User::factory()->create());

    Http::fake(['https://nowhere.example/*' => Http::response('Not found', 404)]);

    $this->postJson(route('mixpost.services.createPixelfedApp'), ['server' => 'nowhere.example'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.server.0', 'This Pixelfed server is not responding or does not exist.');

    expect(ServiceManager::get('pixelfed.nowhere.example', 'configuration'))->toBe([]);
});

it('sends the user to the chosen server to authorize', function () {
    $url = SocialProviderManager::connect('pixelfed', ['data' => ['server' => 'pixelfed.social']])->getAuthUrl();

    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    expect($url)->toStartWith('https://pixelfed.social/oauth/authorize?')
        ->and($query['client_id'])->toBe('px-client')
        ->and($query['scope'])->toBe('read write')
        ->and($query['redirect_uri'])->toBe(route('mixpost.callbackSocialProvider', ['provider' => 'pixelfed']));
});

it('keeps the limits the server sets on the account', function () {
    Http::fake([
        'https://pixelfed.social/api/v1/accounts/verify_credentials' => Http::response([
            'id' => '42', 'display_name' => '', 'username' => 'jane', 'avatar' => 'https://pixelfed.social/a.jpg',
        ]),
        'https://pixelfed.social/api/v1/instance' => Http::response([
            'configuration' => ['statuses' => ['max_characters' => 500, 'max_media_attachments' => 4]],
        ]),
    ]);

    $response = pixelfedProvider(pixelfedAccount())->getAccount();

    expect($response->context())->toMatchArray([
        'id' => '42',
        'name' => 'jane',
        'username' => 'jane',
        'data' => ['server' => 'pixelfed.social', 'max_chars' => 500, 'max_media_count' => 4],
    ]);
});

it('uses the server limits in the post configs', function () {
    $configs = pixelfedAccount(['max_chars' => 500, 'max_media_count' => 4])->postConfigs();

    expect($configs['text_char_limit']['max']['default'])->toBe(500)
        ->and($configs['media_limit']['max']['photos']['default'])->toBe(4)
        ->and($configs['media_limit']['min']['photos']['default'])->toBe(1)
        ->and($configs['media_text_requirement_operator']['default'])->toBe('and');

    expect(pixelfedAccount()->postConfigs()['text_char_limit']['max']['default'])->toBe(2000);
});

it('refuses a post without media', function () {
    Http::fake();

    $response = pixelfedProvider(pixelfedAccount())->publishPost('Hello', collect());

    expect($response->hasError())->toBeTrue();

    Http::assertNothingSent();
});

it('publishes a photo with its caption', function () {
    Http::fake([
        'https://pixelfed.social/api/v2/media' => Http::response(['id' => 'M1', 'url' => 'https://pixelfed.social/m1.jpg']),
        'https://pixelfed.social/api/v1/statuses' => Http::response(['id' => 'P1']),
    ]);

    $response = pixelfedProvider(pixelfedAccount())->publishPost('Hello', collect([pixelfedPhoto()]));

    expect($response->context())->toBe(['id' => 'P1']);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://pixelfed.social/api/v1/statuses'
        && $request['status'] === 'Hello'
        && $request['media_ids'] === ['M1']);
});

it('marks the account unauthorized when the token is refused', function () {
    Http::fake([
        'https://pixelfed.social/api/v2/media' => Http::response(['error' => 'The access token is invalid'], 401),
    ]);

    $response = pixelfedProvider(pixelfedAccount())->publishPost('Hello', collect([pixelfedPhoto()]));

    expect($response->isUnauthorized())->toBeTrue();
});

it('links a published post to the server', function () {
    $account = pixelfedAccount();

    $resource = new \Inovector\Mixpost\Http\Resources\AccountResource($account);
    $resource->resource->setRelation('pivot', (object) ['provider_post_id' => 'P1']);

    expect(PixelfedProvider::externalPostUrl($resource))->toBe('https://pixelfed.social/p/jane/P1');
});

it('links the account to its profile on the server', function () {
    $resource = new \Inovector\Mixpost\Http\Resources\AccountResource(pixelfedAccount());

    expect($resource->toArray(request())['external_account_url'])->toBe('https://pixelfed.social/jane');
});

it('authorizes an account again on the server it is on', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('mixpost.accounts.add', ['provider' => 'pixelfed']), ['server' => 'pixelfed.social'])
        ->assertRedirectContains('https://pixelfed.social/oauth/authorize?');
});

it('asks to connect again when the server has no app', function () {
    $this->actingAs(User::factory()->create());

    $this->from(route('mixpost.accounts.index'))
        ->post(route('mixpost.accounts.add', ['provider' => 'pixelfed']), ['server' => 'gram.social'])
        ->assertRedirect(route('mixpost.accounts.index'))
        ->assertSessionHasErrors('server');
});

it('updates the metrics of a day already processed', function () {
    $account = pixelfedAccount();

    ImportedPost::factory()->create([
        'account_id' => $account->id,
        'metrics' => ['replies' => 1, 'reblogs' => 2, 'favourites' => 3],
        'created_at' => Carbon::today()->toDateString(),
    ]);

    (new ProcessPixelfedMetricsJob($account))->handle();

    ImportedPost::where('account_id', $account->id)->update(['metrics' => json_encode(['replies' => 5, 'reblogs' => 6, 'favourites' => 7])]);

    (new ProcessPixelfedMetricsJob($account))->handle();

    expect(Metric::where('account_id', $account->id)->count())->toBe(1)
        ->and(Metric::where('account_id', $account->id)->first()->data['favourites'])->toEqual(7);
});
